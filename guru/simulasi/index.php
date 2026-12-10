<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('guru');

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$idUser = (int)($_SESSION['id_user'] ?? 0);
$s = $conn->prepare('SELECT id_guru FROM guru WHERE id_user=? LIMIT 1');
$s->bind_param('i', $idUser);
$s->execute();
$guru = $s->get_result()->fetch_assoc();
$s->close();
if (!$guru) { http_response_code(403); exit('Profil guru belum terdaftar.'); }
$idGuru = (int)$guru['id_guru'];

$error = '';
$editData = null;
$editId = (int)($_GET['edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id_simulasi'] ?? 0);
        $idMateri = (int)($_POST['id_materi'] ?? 0);
        $judul = trim($_POST['judul_simulasi'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $petunjuk = trim($_POST['petunjuk'] ?? '');
        $a = (float)($_POST['koefisien_a'] ?? 2);
        $b = (float)($_POST['konstanta_b'] ?? 3);
        $min = (int)($_POST['nilai_min'] ?? -5);
        $max = (int)($_POST['nilai_max'] ?? 10);
        $status = $_POST['status'] ?? 'draft';

        $check = $conn->prepare('SELECT id_materi FROM materi WHERE id_materi=? AND id_guru=? LIMIT 1');
        $check->bind_param('ii', $idMateri, $idGuru);
        $check->execute();
        $materiValid = $check->get_result()->num_rows === 1;
        $check->close();

        if (!$materiValid) $error = 'Pilih materi yang dibuat oleh akun Guru Anda.';
        elseif ($judul === '' || mb_strlen($judul) > 150) $error = 'Judul simulasi wajib diisi (maksimal 150 karakter).';
        elseif (!in_array($status, ['draft','publikasi','arsip'], true)) $error = 'Status simulasi tidak valid.';
        elseif ($min < -100 || $max > 100 || $min >= $max) $error = 'Rentang nilai harus antara -100 sampai 100 dan nilai minimum harus lebih kecil dari maksimum.';
        elseif (abs($a) > 1000 || abs($b) > 1000) $error = 'Koefisien dan konstanta maksimal 1000.';
        else {
            if ($id > 0) {
                $q = $conn->prepare('UPDATE simulasi_pembelajaran SET id_materi=?, judul_simulasi=?, deskripsi=?, petunjuk=?, koefisien_a=?, konstanta_b=?, nilai_min=?, nilai_max=?, status=? WHERE id_simulasi=? AND id_guru=?');
                $q->bind_param('isssddiissi', $idMateri, $judul, $deskripsi, $petunjuk, $a, $b, $min, $max, $status, $id, $idGuru);
            } else {
                $q = $conn->prepare('INSERT INTO simulasi_pembelajaran (id_materi,id_guru,judul_simulasi,deskripsi,petunjuk,koefisien_a,konstanta_b,nilai_min,nilai_max,status) VALUES (?,?,?,?,?,?,?,?,?,?)');
                $q->bind_param('iisssddiis', $idMateri, $idGuru, $judul, $deskripsi, $petunjuk, $a, $b, $min, $max, $status);
            }
            if ($q->execute()) {
                $q->close();
                header('Location: index.php?saved=1');
                exit;
            }
            $q->close();
            $error = 'Simulasi gagal disimpan. Pastikan tabel simulasi_pembelajaran sudah dibuat melalui file migrasi.';
        }
        $editData = [
            'id_simulasi'=>$id, 'id_materi'=>$idMateri, 'judul_simulasi'=>$judul,
            'deskripsi'=>$deskripsi, 'petunjuk'=>$petunjuk, 'koefisien_a'=>$a,
            'konstanta_b'=>$b, 'nilai_min'=>$min, 'nilai_max'=>$max, 'status'=>$status
        ];
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id_simulasi'] ?? 0);
        $q = $conn->prepare('DELETE FROM simulasi_pembelajaran WHERE id_simulasi=? AND id_guru=?');
        $q->bind_param('ii', $id, $idGuru);
        if ($q->execute() && $q->affected_rows > 0) {
            $q->close();
            header('Location: index.php?deleted=1');
            exit;
        }
        $q->close();
        $error = 'Simulasi tidak ditemukan atau bukan milik akun Anda.';
    }
}

$materials = [];
$q = $conn->prepare('SELECT m.id_materi,m.judul_materi,b.judul_bab,sb.judul_subbab FROM materi m JOIN subbab sb ON sb.id_subbab=m.id_subbab JOIN bab b ON b.id_bab=sb.id_bab WHERE m.id_guru=? ORDER BY b.urutan,sb.urutan,m.urutan');
$q->bind_param('i', $idGuru);
$q->execute();
$materials = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$q->close();

if (!$editData && $editId > 0) {
    $q = $conn->prepare('SELECT * FROM simulasi_pembelajaran WHERE id_simulasi=? AND id_guru=? LIMIT 1');
    $q->bind_param('ii', $editId, $idGuru);
    $q->execute();
    $editData = $q->get_result()->fetch_assoc();
    $q->close();
    if (!$editData) $error = 'Simulasi yang ingin diedit tidak ditemukan.';
}

$q = $conn->prepare('SELECT sp.*,m.judul_materi,b.judul_bab,sb.judul_subbab FROM simulasi_pembelajaran sp JOIN materi m ON m.id_materi=sp.id_materi JOIN subbab sb ON sb.id_subbab=m.id_subbab JOIN bab b ON b.id_bab=sb.id_bab WHERE sp.id_guru=? ORDER BY sp.updated_at DESC,sp.id_simulasi DESC');
$q->bind_param('i', $idGuru);
$q->execute();
$rows = $q->get_result()->fetch_all(MYSQLI_ASSOC);
$q->close();

$val = function($key, $default='') use ($editData) { return e($editData[$key] ?? $default); };
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen Simulasi | MathLearn</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.wrap{width:min(1160px,94%);margin:30px auto 58px}.head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:20px}.head h1{margin:0;color:#193762;font-size:clamp(25px,3vw,32px);letter-spacing:-.7px}.muted{color:#8090aa;font-size:12px;line-height:1.7;margin:7px 0}.btn{display:inline-flex;align-items:center;justify-content:center;border:0;border-radius:10px;padding:10px 15px;background:linear-gradient(100deg,#575df0,#8375ff);color:#fff;text-decoration:none;font:inherit;font-size:11px;font-weight:800;cursor:pointer;transition:.2s;box-shadow:0 5px 14px #5b61ef20}.btn:hover{transform:translateY(-1px)}.btn.secondary{background:#edf0ff;color:#575be4;box-shadow:none}.btn.danger{background:#fff0f1;color:#b32c3c;box-shadow:none}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:18px 0 22px}.stat{background:#fff;border:1px solid #e5eaff;border-radius:15px;padding:16px 18px;display:flex;align-items:center;gap:13px;box-shadow:0 6px 20px #203d7606}.stat-icon{width:42px;height:42px;border-radius:13px;background:#eef0ff;color:#6264f1;display:grid;place-items:center;font-size:18px;font-weight:900}.stat small{display:block;color:#8191aa;font-size:10px;font-weight:800;letter-spacing:.4px}.stat strong{display:block;color:#193762;font-size:22px;margin-top:3px}
.panel{background:#fff;border:1px solid #e5eaff;border-radius:18px;padding:22px;margin-bottom:19px;box-shadow:0 9px 28px #203d7607;position:relative;overflow:hidden}.panel.form-panel:before{content:"";position:absolute;left:0;top:0;width:100%;height:4px;background:linear-gradient(90deg,#575df0,#8877ff)}.panel h2{font-size:17px;color:#193762;margin:0 0 7px}.panel .panel-sub{font-size:11px;color:#8090aa;line-height:1.7;margin:0 0 18px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.field{display:flex;flex-direction:column;gap:7px}.field.full{grid-column:1/-1}.field label{font-size:11px;font-weight:800;color:#435a7b}.field input,.field select,.field textarea{width:100%;padding:11px 12px;border:1px solid #dfe6f5;border-radius:10px;font:inherit;font-size:12px;color:#243b60;background:#fbfcff;transition:border-color .15s,box-shadow .15s}.field input:focus,.field select:focus,.field textarea:focus{outline:none;border-color:#7777ff;box-shadow:0 0 0 3px #7777ff19;background:#fff}.field textarea{min-height:86px;resize:vertical;line-height:1.6}.hint{background:#f4f6ff;border:1px solid #e7eaff;padding:12px 14px;border-radius:11px;color:#53678a;font-size:11px;line-height:1.7}.formula-preview{background:linear-gradient(120deg,#eef1ff,#f5efff);border:1px solid #e1e5ff;border-radius:14px;padding:17px 19px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.formula-preview .label{font-size:10px;color:#777fbc;font-weight:900;letter-spacing:.7px}.formula-preview .equation{font-size:25px;color:#5358e9;font-weight:900;letter-spacing:-.4px}.formula-preview .explain{font-size:11px;color:#67769a}.actions{display:flex;gap:9px;align-items:center;flex-wrap:wrap}.notice{padding:13px 15px;border-radius:11px;margin-bottom:15px;font-size:12px}.notice.error{background:#fff1f2;color:#a52b36;border:1px solid #f4c8cc}.notice.ok{background:#edfbf4;color:#176b48;border:1px solid #b8e7d0}.table-wrap{overflow:auto;border:1px solid #edf0fa;border-radius:12px}table{width:100%;border-collapse:collapse;font-size:12px;min-width:750px}th,td{padding:12px 13px;text-align:left;border-bottom:1px solid #e8eef5;vertical-align:middle}th{background:#f7f8ff;color:#7b89a6;font-size:10px;font-weight:800;letter-spacing:.3px}td{color:#455c7d}tr:last-child td{border-bottom:0}td:first-child{font-weight:800;color:#1e385f}.pill{display:inline-block;padding:5px 9px;border-radius:20px;background:#eaf3ff;color:#1769c7;font-size:10px;font-weight:800}.pill.draft{background:#fff4df;color:#986313}.pill.arsip{background:#f0f1f3;color:#687386}.formula{font-weight:900;color:#5c60ed;white-space:nowrap}.empty{padding:23px;text-align:center;color:#8090aa;background:#f8faff;border-radius:11px;font-size:12px}.list-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}.list-head h2{margin:0}.list-head p{margin:6px 0 0;color:#8090aa;font-size:11px}
@media(max-width:720px){.wrap{width:92%;margin:22px auto 40px}.stats{grid-template-columns:1fr}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.panel{padding:17px}.formula-preview .equation{font-size:22px}}
</style>
<link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
<style>
:root{--ml-persist-sidebar:246px}
body{padding-left:var(--ml-persist-sidebar)!important;}
.persistent-sidebar{position:fixed;left:0;top:0;bottom:0;width:246px;z-index:1000;background:linear-gradient(180deg,#142849,#1b3762);color:#fff;display:flex;flex-direction:column;padding:24px 16px;box-shadow:8px 0 24px #10254418;overflow-y:auto;font-family:inherit}
.persistent-sidebar a{text-decoration:none;color:#d5e1f4}.persistent-sidebar .ps-brand{display:flex;align-items:center;gap:10px;padding:3px 7px 24px;color:#fff;font-weight:900;font-size:16px}.persistent-sidebar .ps-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#6b70ff,#25c2c8);display:grid;place-items:center;font-size:20px;font-weight:900}.persistent-sidebar .ps-label{font-size:9px;letter-spacing:1.4px;color:#8fa9cf;font-weight:900;padding:0 10px 10px}.persistent-sidebar nav{display:flex;flex-direction:column;gap:5px}.persistent-sidebar nav a{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:11px;font-size:12px;font-weight:750;transition:.2s}.persistent-sidebar nav a:hover,.persistent-sidebar nav a.active{background:linear-gradient(100deg,#5268e8,#6875f0);color:#fff}.persistent-sidebar nav .ps-ico{width:21px;text-align:center;font-size:15px}.persistent-sidebar .ps-bottom{margin-top:auto;border-top:1px solid #ffffff18;padding-top:15px;font-size:11px;color:#b8c9e2}.persistent-sidebar .ps-bottom a{display:block;margin-top:12px;padding:9px;border-radius:9px}.persistent-sidebar .ps-bottom a:hover{background:#ffffff12;color:white}.ps-mobile-toggle{display:none;position:fixed;left:10px;top:10px;z-index:1002;border:0;border-radius:10px;background:#5064e8;color:white;width:40px;height:40px;font-size:20px;box-shadow:0 4px 12px #243b7750;cursor:pointer}
@media(max-width:760px){body{padding-left:0!important}.persistent-sidebar{transform:translateX(-105%);transition:transform .22s}.persistent-sidebar.open{transform:translateX(0)}.ps-mobile-toggle{display:block}.persistent-sidebar.open:after{content:'';position:fixed;inset:0 0 0 246px;background:#101c304d;z-index:-1}}
</style>
</head>
<body class="dashboard-body">
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/guru/dashboard.php"><span class="ps-mark">M</span> MathLearn</a><div class="ps-label">MENU GURU</div><nav><a href="/mathlearn/guru/dashboard.php" data-ps-path="/guru/dashboard.php"><span class="ps-ico">⌂</span>Dashboard</a><a href="/mathlearn/guru/materi/index.php" data-ps-path="/guru/materi/index.php"><span class="ps-ico">▤</span>Materi Pembelajaran</a><a href="/mathlearn/guru/media/index.php" data-ps-path="/guru/media/index.php"><span class="ps-ico">▣</span>Media Multimedia</a><a href="/mathlearn/guru/simulasi/index.php" data-ps-path="/guru/simulasi/index.php"><span class="ps-ico">∑</span>Manajemen Simulasi</a><a href="/mathlearn/guru/kuis/index.php" data-ps-path="/guru/kuis/index.php"><span class="ps-ico">✎</span>Evaluasi / Quiz</a><a href="/mathlearn/guru/siswa/index.php" data-ps-path="/guru/siswa/index.php"><span class="ps-ico">♙</span>Data & Progres Siswa</a></nav><div class="ps-bottom">Ruang Kerja Guru<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button>
<header class="topbar"><a class="small-brand" href="../dashboard.php"><span class="brand-mark mini">M</span> MathLearn</a><div class="topbar-user"><span><?=e($_SESSION['nama']??'Guru')?></span><span class="role-pill">Guru</span><a href="../../logout.php">Keluar</a></div></header>
<main class="wrap">
<div class="head"><div><p class="muted">RUANG GURU / KONTEN INTERAKTIF</p><h1>Manajemen Simulasi</h1><p class="muted">Rancang simulasi persamaan linear interaktif untuk membantu siswa memahami konsep matematika.</p></div><a class="btn secondary" href="../dashboard.php">← Dashboard</a></div><div class="stats"><div class="stat"><div class="stat-icon">∑</div><div><small>TOTAL SIMULASI</small><strong><?=count($rows)?></strong></div></div><div class="stat"><div class="stat-icon">↗</div><div><small>DIPUBLIKASIKAN</small><strong><?=count(array_filter($rows,fn($r)=>$r['status']==='publikasi'))?></strong></div></div><div class="stat"><div class="stat-icon">◷</div><div><small>SIMULASI DRAFT</small><strong><?=count(array_filter($rows,fn($r)=>$r['status']==='draft'))?></strong></div></div></div>
<?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?>
<?php if(isset($_GET['saved'])): ?><div class="notice ok">Simulasi berhasil disimpan.</div><?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="notice ok">Simulasi berhasil dihapus.</div><?php endif; ?>
<section class="panel">
<h2><?= $editData ? 'Edit Simulasi' : 'Buat Simulasi Baru' ?></h2>
<p class="muted">Atur materi, informasi, koefisien, konstanta, dan rentang nilai untuk simulasi persamaan linear <strong>y = ax + b</strong>.</p>
<?php if(!$materials): ?><div class="empty">Belum ada materi yang dibuat oleh akun Guru ini. Buat materi terlebih dahulu sebelum menambahkan simulasi.</div><?php else: ?>
<form method="post">
<input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id_simulasi" value="<?=$val('id_simulasi','0')?>">
<div class="form-grid">
<div class="field full"><label for="id_materi">Materi terkait *</label><select name="id_materi" id="id_materi" required><option value="">Pilih materi</option><?php foreach($materials as $m): ?><option value="<?=$m['id_materi']?>" <?=((int)($editData['id_materi']??0)===(int)$m['id_materi'])?'selected':''?>><?=e($m['judul_materi'].' — '.$m['judul_bab'].' / '.$m['judul_subbab'])?></option><?php endforeach; ?></select></div>
<div class="field full"><label for="judul_simulasi">Judul simulasi *</label><input id="judul_simulasi" name="judul_simulasi" maxlength="150" required value="<?=$val('judul_simulasi')?>" placeholder="Contoh: Simulasi Persamaan Linear"></div>
<div class="field full"><label for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi" placeholder="Jelaskan tujuan simulasi..."><?=$val('deskripsi')?></textarea></div>
<div class="field full"><label for="petunjuk">Petunjuk untuk siswa</label><textarea id="petunjuk" name="petunjuk" placeholder="Geser slider untuk mengubah nilai x..."><?=$val('petunjuk')?></textarea></div>
<div class="field"><label for="koefisien_a">Koefisien (a) pada y = ax + b</label><input type="number" step="0.01" min="-1000" max="1000" id="koefisien_a" name="koefisien_a" value="<?=$val('koefisien_a','2')?>" required></div>
<div class="field"><label for="konstanta_b">Konstanta (b)</label><input type="number" step="0.01" min="-1000" max="1000" id="konstanta_b" name="konstanta_b" value="<?=$val('konstanta_b','3')?>" required></div>
<div class="field"><label for="nilai_min">Nilai minimum x</label><input type="number" min="-100" max="99" id="nilai_min" name="nilai_min" value="<?=$val('nilai_min','-5')?>" required></div>
<div class="field"><label for="nilai_max">Nilai maksimum x</label><input type="number" min="-99" max="100" id="nilai_max" name="nilai_max" value="<?=$val('nilai_max','10')?>" required></div>
<div class="field"><label for="status">Status</label><select id="status" name="status"><option value="draft" <?=($val('status','draft')==='draft')?'selected':''?>>Draft</option><option value="publikasi" <?=($val('status')==='publikasi')?'selected':''?>>Publikasikan untuk siswa</option><option value="arsip" <?=($val('status')==='arsip')?'selected':''?>>Arsip</option></select></div>
<div class="field full"><div class="formula-preview"><div><div class="label">PREVIEW PERSAMAAN</div><div class="equation" id="formulaPreview">y = 2x + 3</div></div><div class="explain">Persamaan linear · y = ax + b</div></div></div><div class="field full"><div class="hint">Catatan: simulasi berstatus Draft atau Arsip tidak terlihat oleh siswa. Hanya simulasi berstatus Publikasi yang dapat dibuka dari akun siswa.</div></div>
</div>
<div class="actions" style="margin-top:16px"><button class="btn" type="submit"><?= $editData ? 'Simpan Perubahan' : 'Simpan Simulasi' ?></button><?php if($editData): ?><a class="btn secondary" href="index.php">Batal Edit</a><?php endif; ?></div>
</form><?php endif; ?>
</section>
<section class="panel"><div class="list-head"><div><h2>Daftar Simulasi Saya</h2><p>Simulasi yang dibuat oleh akun Guru ini.</p></div><span class="pill"><?=count($rows)?> simulasi</span></div>
<?php if(!$rows): ?><div class="empty">Belum ada simulasi. Gunakan formulir di atas untuk membuat simulasi pertama.</div><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Judul</th><th>Materi</th><th>Persamaan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><strong><?=e($r['judul_simulasi'])?></strong></td><td><?=e($r['judul_materi'])?></td><td class="formula">y = <?=e(rtrim(rtrim(number_format((float)$r['koefisien_a'],2,'.',''),'0'),'.'))?>x <?=((float)$r['konstanta_b']<0?'-':'+')?> <?=e(rtrim(rtrim(number_format(abs((float)$r['konstanta_b']),2,'.',''),'0'),'.'))?></td><td><span class="pill <?=e($r['status'])?>"><?=e(ucfirst($r['status']))?></span></td><td><div class="actions"><a class="btn secondary" href="index.php?edit=<?=$r['id_simulasi']?>">Edit</a><form method="post" onsubmit="return confirm('Hapus simulasi ini?')" style="display:inline"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id_simulasi" value="<?=$r['id_simulasi']?>"><button class="btn danger" type="submit">Hapus</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</section>
</main><script>
(function(){const a=document.getElementById('koefisien_a'),b=document.getElementById('konstanta_b'),out=document.getElementById('formulaPreview');if(!a||!b||!out)return;function fmt(n){return Number(n).toLocaleString('id-ID',{maximumFractionDigits:2});}function update(){const av=parseFloat(a.value)||0,bv=parseFloat(b.value)||0;out.textContent='y = '+fmt(av)+'x '+(bv<0?'−':' + ')+' '+fmt(Math.abs(bv));}a.addEventListener('input',update);b.addEventListener('input',update);update();})();
</script><script src="/mathlearn/assets/js/theme.js"></script>
<script>(function(){const s=document.getElementById('persistentSidebar'),b=document.getElementById('psToggle');if(!s||!b)return;const path=location.pathname; s.querySelectorAll('nav a').forEach(a=>{if(path===a.getAttribute('data-ps-path'))a.classList.add('active')});b.addEventListener('click',()=>s.classList.toggle('open'));document.addEventListener('click',e=>{if(innerWidth<=760&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b)s.classList.remove('open')});})();</script>
<script id="mathlearn-sidebar-active-fix">
(function(){
 const sidebar=document.getElementById('persistentSidebar');
 if(!sidebar)return;
 const path=(location.pathname.replace(/^\/mathlearn(?=\/|$)/,'')||'/').replace(/\\/g,'/');
 const links=sidebar.querySelectorAll('nav a[data-ps-path]');
 links.forEach(link=>{
   const target=(link.getAttribute('data-ps-path')||'').replace(/\\/g,'/');
   let active=false;
   if(target.endsWith('/dashboard.php')) active=(path===target);
   else {
     const base=target.replace(/index\.php$/,'').replace(/\/$/,'');
     active=(path===target || path===base || path.startsWith(base+'/'));
   }
   link.classList.toggle('active',active);
   if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');
 });
})();
</script>
<style id="mathlearn-sidebar-active-style">
.persistent-sidebar nav a.active,.persistent-sidebar nav a[aria-current="page"]{background:linear-gradient(100deg,#5d61ee,#626ce8)!important;color:#fff!important;box-shadow:0 8px 18px #4b55dd40!important;border-radius:12px!important}
.persistent-sidebar nav a:not(.active):hover{background:#ffffff12!important;color:#fff!important}
</style>
</body></html>
