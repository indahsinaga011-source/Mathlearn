<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('guru');

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$idUser = (int)($_SESSION['id_user'] ?? 0);
$stmt = $conn->prepare('SELECT id_guru FROM guru WHERE id_user=? LIMIT 1');
$stmt->bind_param('i', $idUser);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$guru) { http_response_code(403); exit('Profil guru belum terdaftar. Hubungi administrator.'); }

$idGuru = (int)$guru['id_guru'];
$error = '';
$editId = (int)($_GET['edit'] ?? 0);
$editRow = null;

if ($editId > 0) {
    $q = $conn->prepare('SELECT * FROM materi WHERE id_materi=? AND id_guru=? LIMIT 1');
    $q->bind_param('ii', $editId, $idGuru);
    $q->execute();
    $editRow = $q->get_result()->fetch_assoc();
    $q->close();
    if (!$editRow) { $editId = 0; $error = 'Materi tidak ditemukan atau bukan milik akun guru ini.'; }
}

function savePdfUpload(array $file): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Upload PDF gagal. Periksa ukuran file dan pengaturan PHP.'];
    if (($file['size'] ?? 0) <= 0 || $file['size'] > 10 * 1024 * 1024) return [null, 'Ukuran PDF maksimal 10 MB.'];
    $original = $file['name'] ?? '';
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') return [null, 'Format file harus PDF.'];

    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) return [null, 'File upload tidak valid.'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    if ($mime !== 'application/pdf') return [null, 'File yang diunggah bukan dokumen PDF yang valid.'];

    $uploadDir = __DIR__ . '/../../uploads/materi_pdf';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) return [null, 'Folder penyimpanan PDF tidak dapat dibuat.'];
    $newName = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($tmp, $uploadDir . DIRECTORY_SEPARATOR . $newName)) return [null, 'File PDF gagal disimpan.'];
    return ['uploads/materi_pdf/' . $newName, null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'bab') {
        $id = (int)($_POST['id_mapel'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $desk = trim($_POST['deskripsi'] ?? '');
        $urut = max(1, (int)($_POST['urutan'] ?? 1));
        if (!$id || $judul === '') $error = 'Mata pelajaran dan judul bab wajib diisi.';
        else {
            $s = $conn->prepare("INSERT INTO bab(id_mapel,judul_bab,deskripsi,urutan,status) VALUES(?,?,?,?,'publikasi')");
            $s->bind_param('issi', $id, $judul, $desk, $urut);
            if (!$s->execute()) $error = 'Bab gagal disimpan. Mungkin nomor urutan sudah digunakan.';
            $s->close();
        }
    } elseif ($aksi === 'subbab') {
        $id = (int)($_POST['id_bab'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $desk = trim($_POST['deskripsi'] ?? '');
        $urut = max(1, (int)($_POST['urutan'] ?? 1));
        if (!$id || $judul === '') $error = 'Pilih bab dan isi judul subbab.';
        else {
            $s = $conn->prepare('INSERT INTO subbab(id_bab,judul_subbab,deskripsi,urutan) VALUES(?,?,?,?)');
            $s->bind_param('issi', $id, $judul, $desk, $urut);
            if (!$s->execute()) $error = 'Subbab gagal disimpan. Periksa urutan subbab.';
            $s->close();
        }
    } elseif ($aksi === 'materi' || $aksi === 'update_materi') {
        $idSubbab = (int)($_POST['id_subbab'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $tujuan = trim($_POST['tujuan'] ?? '');
        $ringkasan = trim($_POST['ringkasan'] ?? '');
        $urut = max(1, (int)($_POST['urutan'] ?? 1));
        $status = $_POST['status'] ?? 'draft';
        if (!in_array($status, ['draft', 'publikasi', 'arsip'], true)) $status = 'draft';

        if (!$idSubbab || $judul === '') {
            $error = 'Pilih subbab dan isi judul materi.';
        } else {
            // Validasi dan simpan file terlebih dahulu jika Guru memilih PDF.
            $uploadedPath = null;
            if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] !== UPLOAD_ERR_NO_FILE) {
                [$uploadedPath, $uploadError] = savePdfUpload($_FILES['file_pdf']);
                if ($uploadError) $error = $uploadError;
            }

            if ($error === '') {
                $conn->begin_transaction();
                try {
                    if ($aksi === 'materi') {
                        $s = $conn->prepare('INSERT INTO materi(id_subbab,id_guru,judul_materi,isi_materi,tujuan_pembelajaran,ringkasan,urutan,status) VALUES(?,?,?,?,?,?,?,?)');
                        $s->bind_param('iissssis', $idSubbab, $idGuru, $judul, $isi, $tujuan, $ringkasan, $urut, $status);
                        if (!$s->execute()) throw new Exception('Materi gagal disimpan.');
                        $idMateri = (int)$conn->insert_id;
                        $s->close();
                    } else {
                        $idMateri = (int)($_POST['id_materi'] ?? 0);
                        $s = $conn->prepare('UPDATE materi SET id_subbab=?,judul_materi=?,isi_materi=?,tujuan_pembelajaran=?,ringkasan=?,urutan=?,status=? WHERE id_materi=? AND id_guru=?');
                        $s->bind_param('issssisii', $idSubbab, $judul, $isi, $tujuan, $ringkasan, $urut, $status, $idMateri, $idGuru);
                        if (!$s->execute()) throw new Exception('Perubahan materi gagal disimpan.');
                        $s->close();
                        $check = $conn->prepare('SELECT id_materi FROM materi WHERE id_materi=? AND id_guru=?');
                        $check->bind_param('ii', $idMateri, $idGuru);
                        $check->execute();
                        $exists = $check->get_result()->num_rows > 0;
                        $check->close();
                        if (!$exists) throw new Exception('Materi tidak ditemukan atau bukan milik akun ini.');
                    }

                    if ($uploadedPath) {
                        $fileTitle = basename($_FILES['file_pdf']['name']);
                        $mediaType = 'dokumen';
                        $mediaDesc = 'Modul PDF materi pembelajaran';
                        $mediaOrder = 1;
                        $m = $conn->prepare('INSERT INTO media_pembelajaran(id_materi,jenis_media,judul_media,file_media,deskripsi,urutan) VALUES(?,?,?,?,?,?)');
                        $m->bind_param('issssi', $idMateri, $mediaType, $fileTitle, $uploadedPath, $mediaDesc, $mediaOrder);
                        if (!$m->execute()) throw new Exception('Informasi PDF gagal disimpan ke database.');
                        $m->close();
                    }

                    $conn->commit();
                    header('Location: index.php?saved=1');
                    exit;
                } catch (Throwable $ex) {
                    $conn->rollback();
                    if ($uploadedPath) {
                        $full = __DIR__ . '/../../' . $uploadedPath;
                        if (is_file($full)) @unlink($full);
                    }
                    $error = $ex->getMessage();
                }
            }
        }
    } elseif ($aksi === 'ubah_status') {
        $mid = (int)($_POST['id_materi'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['draft', 'publikasi', 'arsip'], true)) $error = 'Status tidak valid.';
        else {
            $s = $conn->prepare('UPDATE materi SET status=? WHERE id_materi=? AND id_guru=?');
            $s->bind_param('sii', $status, $mid, $idGuru);
            if (!$s->execute()) $error = 'Status materi gagal diperbarui.';
            $s->close();
        }
    }
    if ($error === '') { header('Location: index.php?saved=1'); exit; }
}

$mapel = $conn->query('SELECT id_mapel,nama_mapel,tingkat FROM mata_pelajaran ORDER BY nama_mapel')->fetch_all(MYSQLI_ASSOC);
$babs = $conn->query('SELECT b.id_bab,b.judul_bab,m.nama_mapel FROM bab b JOIN mata_pelajaran m ON m.id_mapel=b.id_mapel ORDER BY m.nama_mapel,b.urutan')->fetch_all(MYSQLI_ASSOC);
$subs = $conn->query('SELECT s.id_subbab,s.judul_subbab,b.judul_bab FROM subbab s JOIN bab b ON b.id_bab=s.id_bab ORDER BY b.urutan,s.urutan')->fetch_all(MYSQLI_ASSOC);

$s = $conn->prepare('SELECT m.id_materi,m.judul_materi,m.status,m.created_at,s.judul_subbab,b.judul_bab,mp.nama_mapel FROM materi m JOIN subbab s ON s.id_subbab=m.id_subbab JOIN bab b ON b.id_bab=s.id_bab JOIN mata_pelajaran mp ON mp.id_mapel=b.id_mapel WHERE m.id_guru=? ORDER BY m.created_at DESC');
$s->bind_param('i', $idGuru);
$s->execute();
$rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);
$s->close();

$existingPdfs = [];
if ($editRow) {
    $p = $conn->prepare("SELECT id_media,judul_media FROM media_pembelajaran WHERE id_materi=? AND jenis_media='dokumen' ORDER BY urutan,id_media");
    $p->bind_param('i', $editId);
    $p->execute();
    $existingPdfs = $p->get_result()->fetch_all(MYSQLI_ASSOC);
    $p->close();
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Materi Pembelajaran - MathLearn</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
.wrap{width:min(1160px,94%);margin:30px auto 60px}.head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:18px}.head h1{color:#18345c;margin:0;font-size:clamp(24px,3vw,32px);letter-spacing:-.8px}.head .muted{margin:7px 0 0;line-height:1.65}.head .btn{margin:0}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:20px 0}.stat{display:flex;align-items:center;gap:13px;background:white;border:1px solid #e5eaff;border-radius:15px;padding:17px 19px;box-shadow:0 6px 20px #283e7706}.stat-icon{width:40px;height:40px;border-radius:12px;background:#eef0ff;color:#5d5ff0;display:grid;place-items:center;font-size:18px;font-weight:800}.stat small{display:block;color:#8090ac;font-size:10px;font-weight:700;letter-spacing:.5px}.stat strong{display:block;color:#18345c;font-size:22px;margin-top:3px}
.tabs{display:flex;gap:8px;padding:7px;background:#e9edff;border:1px solid #e2e8ff;border-radius:13px;margin:20px 0 15px;width:max-content;max-width:100%;flex-wrap:wrap}.tab-btn{border:0;border-radius:9px;padding:11px 17px;background:transparent;color:#697b9b;font:inherit;font-size:12px;font-weight:800;cursor:pointer;transition:.18s}.tab-btn.active{background:white;color:#5659e7;box-shadow:0 3px 12px #344a870e}.tab-grid{display:grid;grid-template-columns:1fr;gap:15px}.card,.panel{background:#fff;border:1px solid #e5eaff;border-radius:18px;padding:23px;box-shadow:0 9px 26px #233b7107}.card{display:none}.card.active{display:block;animation:fadeIn .2s ease}.card h2,.panel h2{font-size:17px;color:#18345c;margin:0 0 7px}.section-desc{color:#8291ab;font-size:11px;line-height:1.65;margin:0 0 17px}
.card label{display:block;font-weight:800;font-size:11px;color:#415979;margin:14px 0 7px}.card input,.card select,.card textarea{width:100%;padding:11px 12px;border:1px solid #dfe6f5;border-radius:10px;font:inherit;font-size:12px;color:#243b60;background:#fbfcff;transition:border-color .15s,box-shadow .15s}.card input:focus,.card select:focus,.card textarea:focus{outline:none;border-color:#7777ff;box-shadow:0 0 0 3px #7777ff19;background:white}.card textarea{min-height:90px;resize:vertical;line-height:1.6}.card .btn{display:inline-flex;align-items:center;justify-content:center;background:linear-gradient(100deg,#595df0,#8276ff);color:#fff;border:0;border-radius:10px;padding:11px 17px;text-decoration:none;cursor:pointer;margin-top:17px;font-size:11px;font-weight:800;box-shadow:0 6px 14px #5d5ff020}.card .btn.light,.btn.light{background:#edf0ff;color:#5659df;box-shadow:none}
.muted{color:#70839a;font-size:12px}.alert{padding:13px 15px;border-radius:11px;background:#eafaf2;color:#176b43;margin:15px 0;border:1px solid #c9f0dc;font-size:12px}.alert.error{background:#fff0f0;color:#a32323;border-color:#f4d1d1}.panel{margin-top:22px}.panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:13px}.panel-head h2{margin:0}.table-wrap{overflow:auto;border:1px solid #edf0fa;border-radius:12px}.table{width:100%;border-collapse:collapse;font-size:12px;min-width:760px}.table th,.table td{text-align:left;padding:12px 13px;border-bottom:1px solid #e9eef8;vertical-align:middle}.table th{background:#f7f8ff;color:#7a89a6;font-size:10px;font-weight:800;letter-spacing:.3px}.table td{color:#455c7d}.table tr:last-child td{border-bottom:0}.table td:first-child{font-weight:800;color:#1e385f}.status{display:inline-block;border-radius:30px;padding:5px 9px;font-size:10px;font-weight:800}.status.publikasi{background:#e7f9f0;color:#16835a}.status.draft{background:#fff4e4;color:#ad7521}.status.arsip{background:#eef1f7;color:#6e7d94}.table .btn{margin:2px;padding:7px 10px;font-size:10px}
.pdf-note{padding:12px;background:#f4f7ff;border:1px solid #e1e8ff;border-radius:10px;color:#405e89;font-size:11px;line-height:1.6;margin-top:12px}.pdf-list{padding:0;margin:8px 0;list-style:none}.pdf-list li{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px solid #edf1f6}.pdf-list form{margin:0}.pdf-list button{border:0;background:#fff0f0;color:#b42332;padding:7px 9px;border-radius:7px;cursor:pointer;font-size:10px}.file-label{display:block;padding:12px!important;border:1px dashed #a9b9e8!important;background:#f8f9ff!important;border-radius:10px}.file-help{font-size:11px;color:#70839a;line-height:1.6;margin-top:7px}
@keyframes fadeIn{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}@media(max-width:700px){.stats{grid-template-columns:1fr}.wrap{width:92%;margin:22px auto 40px}.card,.panel{padding:17px}.tabs{width:100%}.tab-btn{flex:1;padding:10px 8px}.head{align-items:flex-start}.table{display:block;overflow:auto}}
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
<header class="topbar"><a class="small-brand" href="../dashboard.php"><span class="brand-mark mini">M</span> MathLearn</a><div class="topbar-user"><span><?=e($_SESSION['nama'])?></span><span class="role-pill">Guru</span><a href="../../logout.php">Keluar</a></div></header>
<main class="wrap">
<div class="head"><div><p class="muted">RUANG GURU / MANAJEMEN KONTEN</p><h1>Materi Pembelajaran</h1><p class="muted">Kelola bab, subbab, materi teks, dan modul PDF.</p></div><a class="btn light" href="../dashboard.php">← Dashboard</a></div><div class="stats"><div class="stat"><div class="stat-icon">▤</div><div><small>JUMLAH BAB</small><strong><?=count($babs)?></strong></div></div><div class="stat"><div class="stat-icon">≡</div><div><small>JUMLAH SUBBAB</small><strong><?=count($subs)?></strong></div></div><div class="stat"><div class="stat-icon">✦</div><div><small>MATERI SAYA</small><strong><?=count($rows)?></strong></div></div></div>
<?php if(isset($_GET['saved'])): ?><div class="alert">Data berhasil disimpan atau diperbarui.</div><?php endif; ?>
<?php if(!empty($_SESSION['pdf_flash'])): ?><div class="alert"><?=e($_SESSION['pdf_flash'])?></div><?php unset($_SESSION['pdf_flash']); endif; ?>
<?php if($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>

<nav class="tabs" role="tablist" aria-label="Pengelolaan konten"><button type="button" class="tab-btn active" data-tab="bab">01 · Bab</button><button type="button" class="tab-btn" data-tab="subbab">02 · Subbab</button><button type="button" class="tab-btn" data-tab="materi">03 · Materi</button></nav><div class="tab-grid">
<section class="card active" data-pane="bab">
<h2>Tambah Bab Pembelajaran</h2><p class="section-desc">Buat kelompok materi berdasarkan topik utama Matematika.</p>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="aksi" value="bab">
<label>Mata Pelajaran</label><select name="id_mapel" required><option value="">Pilih mata pelajaran</option><?php foreach($mapel as $m): ?><option value="<?=$m['id_mapel']?>"><?=e($m['nama_mapel'])?> - Kelas <?=e($m['tingkat'])?></option><?php endforeach; ?></select>
<label>Judul Bab</label><input name="judul" maxlength="150" required placeholder="Contoh: Aljabar"><label>Deskripsi</label><textarea name="deskripsi"></textarea><label>Urutan Bab</label><input type="number" name="urutan" min="1" value="1"><button class="btn">Simpan Bab</button></form>
</section>
<section class="card" data-pane="subbab">
<h2>Tambah Subbab</h2><p class="section-desc">Susun subtopik di dalam bab agar materi lebih terstruktur.</p>
<form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="aksi" value="subbab">
<label>Pilih Bab</label><select name="id_bab" required><option value="">Pilih bab</option><?php foreach($babs as $b): ?><option value="<?=$b['id_bab']?>"><?=e($b['nama_mapel'])?> — <?=e($b['judul_bab'])?></option><?php endforeach; ?></select>
<label>Judul Subbab</label><input name="judul" maxlength="150" required placeholder="Contoh: Bentuk Aljabar"><label>Deskripsi</label><textarea name="deskripsi"></textarea><label>Urutan Subbab</label><input type="number" name="urutan" min="1" value="1"><button class="btn">Simpan Subbab</button></form>
</section>
<section class="card" data-pane="materi">
<h2><?= $editRow ? 'Edit Materi' : '3. Tambah Materi' ?></h2>
<?php if($editRow): ?><p class="muted">Sedang mengedit: <?=e($editRow['judul_materi'])?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="aksi" value="<?=$editRow?'update_materi':'materi'?>">
<?php if($editRow): ?><input type="hidden" name="id_materi" value="<?=$editRow['id_materi']?>"><?php endif; ?>
<label>Pilih Subbab</label><select name="id_subbab" required><option value="">Pilih subbab</option><?php foreach($subs as $x): ?><option value="<?=$x['id_subbab']?>" <?=((int)($editRow['id_subbab']??0)===(int)$x['id_subbab'])?'selected':''?>><?=e($x['judul_bab'])?> — <?=e($x['judul_subbab'])?></option><?php endforeach; ?></select>
<label>Judul Materi</label><input name="judul" maxlength="150" required placeholder="Contoh: Pengertian Variabel" value="<?=e($editRow['judul_materi']??'')?>">
<label>Tujuan Pembelajaran</label><textarea name="tujuan"><?=e($editRow['tujuan_pembelajaran']??'')?></textarea>
<label>Isi Materi (opsional jika menggunakan PDF)</label><textarea name="isi" style="min-height:120px" placeholder="Tuliskan materi pembelajaran..."><?=e($editRow['isi_materi']??'')?></textarea>
<label>Ringkasan</label><textarea name="ringkasan"><?=e($editRow['ringkasan']??'')?></textarea>
<label>Upload Modul PDF</label><input class="file-label" type="file" name="file_pdf" accept="application/pdf,.pdf">
<div class="file-help">Format PDF saja, maksimal 10 MB. PDF akan tersimpan sebagai dokumen yang terhubung dengan materi ini.</div>
<?php if($existingPdfs): ?><div class="pdf-note"><strong>PDF yang sudah diunggah</strong><ul class="pdf-list"><?php foreach($existingPdfs as $pdf): ?><li><span><?=e($pdf['judul_media'])?></span><form method="post" action="hapus_pdf.php" onsubmit="return confirm('Hapus file PDF ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="id_media" value="<?=$pdf['id_media']?>"><button type="submit">Hapus PDF</button></form></li><?php endforeach; ?></ul></div><?php endif; ?>
<label>Urutan Materi</label><input type="number" name="urutan" min="1" value="<?=e($editRow['urutan']??1)?>">
<label>Status</label><select name="status"><option value="draft" <?=($editRow['status']??'draft')==='draft'?'selected':''?>>Draft</option><option value="publikasi" <?=($editRow['status']??'')==='publikasi'?'selected':''?>>Publikasikan</option><option value="arsip" <?=($editRow['status']??'')==='arsip'?'selected':''?>>Arsip</option></select>
<button class="btn"><?=$editRow?'Simpan Perubahan':'Simpan Materi'?></button><?php if($editRow): ?> <a class="btn light" href="index.php">Batal</a><?php endif; ?>
</form>
</section>
</div>

<section class="panel"><h2>Daftar Materi Saya</h2>
<?php if(!$rows): ?><p class="muted">Belum ada materi. Tambahkan bab, subbab, lalu materi melalui formulir di atas.</p>
<?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Judul Materi</th><th>Mata Pelajaran</th><th>Bab / Subbab</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?=e($r['judul_materi'])?></td><td><?=e($r['nama_mapel'])?></td><td><?=e($r['judul_bab'])?> / <?=e($r['judul_subbab'])?></td><td><?=e($r['status'])?></td><td><?=e($r['created_at'])?></td><td style="white-space:nowrap"><a class="btn light" style="margin:2px;padding:7px 10px" href="index.php?edit=<?=$r['id_materi']?>">Edit</a><form method="post" style="display:inline-block;margin:0"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="aksi" value="ubah_status"><input type="hidden" name="id_materi" value="<?=$r['id_materi']?>"><?php if($r['status']==='publikasi'): ?><input type="hidden" name="status" value="draft"><button class="btn" style="margin:2px;padding:7px 10px;background:#b7791f">Jadikan Draft</button><?php else: ?><input type="hidden" name="status" value="publikasi"><button class="btn" style="margin:2px;padding:7px 10px">Publikasikan</button><?php endif; ?></form></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>
</main><script>(function(){const buttons=[...document.querySelectorAll(".tab-btn")],panes=[...document.querySelectorAll("[data-pane]")];function activate(n){buttons.forEach(b=>b.classList.toggle("active",b.dataset.tab===n));panes.forEach(p=>p.classList.toggle("active",p.dataset.pane===n));}buttons.forEach(b=>b.addEventListener("click",()=>activate(b.dataset.tab)));<?php if($editRow): ?>activate("materi");<?php endif; ?>})();</script><script src="/mathlearn/assets/js/theme.js"></script>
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
