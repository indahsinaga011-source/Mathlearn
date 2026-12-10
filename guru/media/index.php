<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('guru');
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$idUser=(int)($_SESSION['id_user']??0);
$stmt=$conn->prepare('SELECT id_guru FROM guru WHERE id_user=? LIMIT 1');
$stmt->bind_param('i',$idUser);$stmt->execute();$guru=$stmt->get_result()->fetch_assoc();$stmt->close();
if(!$guru){http_response_code(403);exit('Profil guru belum terdaftar.');}
$idGuru=(int)$guru['id_guru'];

function validYoutube(string $url): bool {
    $p=parse_url($url);
    if(!$p||!in_array(strtolower($p['scheme']??''),['http','https'],true))return false;
    $host=strtolower($p['host']??'');$path=$p['path']??'';
    if($host==='youtu.be')return (bool)preg_match('~^/[A-Za-z0-9_-]{6,20}$~',$path);
    if(!in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true))return false;
    parse_str($p['query']??'',$q);
    if(!empty($q['v'])&&preg_match('/^[A-Za-z0-9_-]{6,20}$/',$q['v']))return true;
    return (bool)preg_match('~^/(embed|shorts)/[A-Za-z0-9_-]{6,20}$~',$path);
}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verifyCsrf();$action=$_POST['action']??'';
    if($action==='add'){
        $idMateri=(int)($_POST['id_materi']??0);$jenis=$_POST['jenis_media']??'';
        $judul=trim($_POST['judul_media']??'');$deskripsi=trim($_POST['deskripsi']??'');
        $urutan=max(1,(int)($_POST['urutan']??1));$url=trim($_POST['url_media']??'');
        $check=$conn->prepare('SELECT id_materi FROM materi WHERE id_materi=? AND id_guru=? LIMIT 1');
        $check->bind_param('ii',$idMateri,$idGuru);$check->execute();
        $owns=$check->get_result()->num_rows===1;$check->close();
        if(!$owns||$judul===''||!in_array($jenis,['video','gambar'],true))$error='Pilih materi milik Anda, jenis media, dan isi judul media.';
        elseif($jenis==='video'&&!validYoutube($url))$error='Masukkan URL video YouTube yang valid.';
        elseif($jenis==='video'){
            $s=$conn->prepare("INSERT INTO media_pembelajaran(id_materi,jenis_media,judul_media,url_media,deskripsi,urutan) VALUES(?,'video',?,?,?,?)");
            $s->bind_param('isssi',$idMateri,$judul,$url,$deskripsi,$urutan);
            if($s->execute()){ $s->close();header('Location:index.php?saved=1');exit; }
            $s->close();$error='Data video gagal disimpan.';
        } elseif($jenis==='gambar'){
            $f=$_FILES['file_gambar']??null;
            if(!$f||($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)$error='Pilih file gambar yang akan diunggah.';
            elseif(($f['size']??0)<=0||$f['size']>5*1024*1024)$error='Ukuran gambar maksimal 5 MB.';
            elseif(!is_uploaded_file($f['tmp_name']??''))$error='File gambar tidak valid.';
            else{
                $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                if(!isset($allowed[$mime]))$error='Format gambar harus JPG, PNG, atau WEBP.';
                else{
                    $dir=__DIR__.'/../../uploads/media';
                    if(!is_dir($dir)&&!mkdir($dir,0755,true))$error='Folder penyimpanan gambar tidak dapat dibuat.';
                    else{
                        $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
                        if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))$error='Gambar gagal disimpan.';
                        else{
                            $path='uploads/media/'.$name;
                            $s=$conn->prepare("INSERT INTO media_pembelajaran(id_materi,jenis_media,judul_media,file_media,deskripsi,urutan) VALUES(?,'gambar',?,?,?,?)");
                            $s->bind_param('isssi',$idMateri,$judul,$path,$deskripsi,$urutan);
                            if($s->execute()){$s->close();header('Location:index.php?saved=1');exit;}
                            $s->close();@unlink($dir.'/'.$name);$error='Informasi gambar gagal disimpan.';
                        }
                    }
                }
            }
        }
    }elseif($action==='delete'){
        $idMedia=(int)($_POST['id_media']??0);
        $s=$conn->prepare("SELECT mp.file_media FROM media_pembelajaran mp JOIN materi m ON m.id_materi=mp.id_materi WHERE mp.id_media=? AND m.id_guru=? AND mp.jenis_media IN('video','gambar') LIMIT 1");
        $s->bind_param('ii',$idMedia,$idGuru);$s->execute();$media=$s->get_result()->fetch_assoc();$s->close();
        if(!$media)$error='Media tidak ditemukan atau bukan milik akun Anda.';
        else{
            $d=$conn->prepare('DELETE FROM media_pembelajaran WHERE id_media=?');$d->bind_param('i',$idMedia);
            if($d->execute()){
                $d->close();if(!empty($media['file_media'])){$full=__DIR__.'/../../'.$media['file_media'];if(is_file($full))@unlink($full);}
                header('Location:index.php?deleted=1');exit;
            }$d->close();$error='Media gagal dihapus.';
        }
    }
}
$s=$conn->prepare('SELECT id_materi,judul_materi FROM materi WHERE id_guru=? ORDER BY created_at DESC');
$s->bind_param('i',$idGuru);$s->execute();$materials=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
$s=$conn->prepare("SELECT mp.id_media,mp.jenis_media,mp.judul_media,mp.created_at,m.judul_materi FROM media_pembelajaran mp JOIN materi m ON m.id_materi=mp.id_materi WHERE m.id_guru=? AND mp.jenis_media IN('video','gambar') ORDER BY mp.created_at DESC,mp.id_media DESC");
$s->bind_param('i',$idGuru);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$s->close();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Media Multimedia | MathLearn</title><link rel="stylesheet" href="../../assets/css/style.css">
<style>
.wrap{width:min(1160px,94%);margin:30px auto 60px}.head{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:18px}.head h1{margin:0;color:#18345c;font-size:clamp(25px,3vw,32px);letter-spacing:-.7px}.muted{color:#8291ab;font-size:12px;line-height:1.7;margin:7px 0 0}.back{display:inline-flex;padding:10px 14px;border-radius:10px;background:#edf0ff;color:#575be4;text-decoration:none;font-size:11px;font-weight:800;transition:.2s}.back:hover{background:#e0e5ff;transform:translateY(-1px)}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:20px 0}.stat{display:flex;align-items:center;gap:13px;background:#fff;border:1px solid #e5eaff;border-radius:15px;padding:16px 19px;box-shadow:0 6px 20px #283e7706}.stat-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:13px;background:#eef0ff;color:#5d5ff0;font-size:18px;font-weight:900}.stat small{display:block;color:#8291ab;font-size:10px;font-weight:800;letter-spacing:.5px}.stat strong{display:block;color:#18345c;font-size:22px;margin-top:3px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px;margin:22px 0}.card,.panel{background:#fff;border:1px solid #e5eaff;border-radius:18px;padding:22px;box-shadow:0 9px 26px #233b7107}.card{position:relative;overflow:hidden}.card:before{content:"";position:absolute;left:0;top:0;width:100%;height:4px;background:linear-gradient(90deg,#5b61f0,#8b78ff)}.card h2,.panel h2{font-size:17px;color:#18345c;margin:0 0 7px}.card .help{font-size:11px;color:#8291ab;line-height:1.65;margin:0 0 17px}.card label{display:block;font-size:11px;font-weight:800;color:#415979;margin:14px 0 7px}.card input,.card select,.card textarea{width:100%;padding:11px 12px;border:1px solid #dfe6f5;border-radius:10px;font:inherit;font-size:12px;color:#243b60;background:#fbfcff;transition:border-color .15s,box-shadow .15s}.card input:focus,.card select:focus,.card textarea:focus{outline:none;border-color:#7777ff;box-shadow:0 0 0 3px #7777ff19;background:#fff}.card textarea{min-height:86px;resize:vertical;line-height:1.6}.card input[type=file]{padding:10px;background:#f8f9ff;border:1px dashed #a9b9e8}.btn{display:inline-flex;align-items:center;justify-content:center;background:linear-gradient(100deg,#595df0,#8276ff);color:#fff;border:0;border-radius:10px;padding:11px 17px;text-decoration:none;cursor:pointer;margin-top:17px;font-size:11px;font-weight:800;box-shadow:0 6px 14px #5d5ff020;transition:.18s}.btn:hover{transform:translateY(-1px)}.alert{padding:13px 15px;border-radius:11px;background:#eafaf2;color:#176b43;margin:17px 0;border:1px solid #c9f0dc;font-size:12px}.alert.error{background:#fff0f0;color:#a32323;border-color:#f4d1d1}.panel{margin-top:22px}.panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:13px}.panel-head h2{margin:0}.panel-head .sub{font-size:11px;color:#8291ab}.table-wrap{overflow:auto;border:1px solid #edf0fa;border-radius:12px}.table{width:100%;border-collapse:collapse;font-size:12px;min-width:700px}.table th,.table td{text-align:left;padding:12px 13px;border-bottom:1px solid #e9eef8;vertical-align:middle}.table th{background:#f7f8ff;color:#7a89a6;font-size:10px;font-weight:800;letter-spacing:.3px}.table td{color:#455c7d}.table tr:last-child td{border-bottom:0}.table td:first-child{font-weight:800;color:#1e385f}.kind{display:inline-block;padding:5px 9px;border-radius:20px;background:#eaf3ff;color:#1769c7;font-size:10px;font-weight:800}.kind.video{background:#f0eaff;color:#7354d9}.delete{border:0;border-radius:8px;padding:8px 11px;background:#fff0f0;color:#b42332;cursor:pointer;font:inherit;font-size:10px;font-weight:800}.empty{padding:25px;color:#8291ab;text-align:center}.upload-preview{display:none;margin:9px 0 0;border-radius:12px;overflow:hidden;border:1px solid #e4eaff;background:#f7f8ff}.upload-preview img{width:100%;max-height:210px;object-fit:contain;display:block}.upload-preview .preview-caption{padding:8px 10px;color:#64748b;font-size:10px}.form-hint{font-size:10px;color:#8291ab;margin-top:6px}
@media(max-width:760px){.grid{grid-template-columns:1fr}.stats{grid-template-columns:1fr}.wrap{width:92%;margin:22px auto 40px}.card,.panel{padding:17px}}
</style><link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
<style>
:root{--ml-persist-sidebar:246px}
body{padding-left:var(--ml-persist-sidebar)!important;}
.persistent-sidebar{position:fixed;left:0;top:0;bottom:0;width:246px;z-index:1000;background:linear-gradient(180deg,#142849,#1b3762);color:#fff;display:flex;flex-direction:column;padding:24px 16px;box-shadow:8px 0 24px #10254418;overflow-y:auto;font-family:inherit}
.persistent-sidebar a{text-decoration:none;color:#d5e1f4}.persistent-sidebar .ps-brand{display:flex;align-items:center;gap:10px;padding:3px 7px 24px;color:#fff;font-weight:900;font-size:16px}.persistent-sidebar .ps-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#6b70ff,#25c2c8);display:grid;place-items:center;font-size:20px;font-weight:900}.persistent-sidebar .ps-label{font-size:9px;letter-spacing:1.4px;color:#8fa9cf;font-weight:900;padding:0 10px 10px}.persistent-sidebar nav{display:flex;flex-direction:column;gap:5px}.persistent-sidebar nav a{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:11px;font-size:12px;font-weight:750;transition:.2s}.persistent-sidebar nav a:hover,.persistent-sidebar nav a.active{background:linear-gradient(100deg,#5268e8,#6875f0);color:#fff}.persistent-sidebar nav .ps-ico{width:21px;text-align:center;font-size:15px}.persistent-sidebar .ps-bottom{margin-top:auto;border-top:1px solid #ffffff18;padding-top:15px;font-size:11px;color:#b8c9e2}.persistent-sidebar .ps-bottom a{display:block;margin-top:12px;padding:9px;border-radius:9px}.persistent-sidebar .ps-bottom a:hover{background:#ffffff12;color:white}.ps-mobile-toggle{display:none;position:fixed;left:10px;top:10px;z-index:1002;border:0;border-radius:10px;background:#5064e8;color:white;width:40px;height:40px;font-size:20px;box-shadow:0 4px 12px #243b7750;cursor:pointer}
@media(max-width:760px){body{padding-left:0!important}.persistent-sidebar{transform:translateX(-105%);transition:transform .22s}.persistent-sidebar.open{transform:translateX(0)}.ps-mobile-toggle{display:block}.persistent-sidebar.open:after{content:'';position:fixed;inset:0 0 0 246px;background:#101c304d;z-index:-1}}
</style>
</head><body class="dashboard-body">
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/guru/dashboard.php"><span class="ps-mark">M</span> MathLearn</a><div class="ps-label">MENU GURU</div><nav><a href="/mathlearn/guru/dashboard.php" data-ps-path="/guru/dashboard.php"><span class="ps-ico">⌂</span>Dashboard</a><a href="/mathlearn/guru/materi/index.php" data-ps-path="/guru/materi/index.php"><span class="ps-ico">▤</span>Materi Pembelajaran</a><a href="/mathlearn/guru/media/index.php" data-ps-path="/guru/media/index.php"><span class="ps-ico">▣</span>Media Multimedia</a><a href="/mathlearn/guru/simulasi/index.php" data-ps-path="/guru/simulasi/index.php"><span class="ps-ico">∑</span>Manajemen Simulasi</a><a href="/mathlearn/guru/kuis/index.php" data-ps-path="/guru/kuis/index.php"><span class="ps-ico">✎</span>Evaluasi / Quiz</a><a href="/mathlearn/guru/siswa/index.php" data-ps-path="/guru/siswa/index.php"><span class="ps-ico">♙</span>Data & Progres Siswa</a></nav><div class="ps-bottom">Ruang Kerja Guru<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button>
<header class="topbar"><a class="small-brand" href="../dashboard.php"><span class="brand-mark mini">M</span> MathLearn</a><div class="topbar-user"><span><?=e($_SESSION['nama']??'Guru')?></span><span class="role-pill">Guru</span><a href="../../logout.php">Keluar</a></div></header>
<main class="wrap"><div class="head"><div><p class="muted">RUANG GURU / MULTIMEDIA</p><h1>Media Multimedia</h1><p class="muted">Tambahkan video YouTube dan gambar ilustrasi ke materi Matematika.</p></div><a class="back" href="../dashboard.php">← Dashboard</a></div><div class="stats"><div class="stat"><div class="stat-icon">▶</div><div><small>VIDEO PEMBELAJARAN</small><strong><?=count(array_filter($rows,fn($r)=>$r['jenis_media']==='video'))?></strong></div></div><div class="stat"><div class="stat-icon">▧</div><div><small>GAMBAR ILUSTRASI</small><strong><?=count(array_filter($rows,fn($r)=>$r['jenis_media']==='gambar'))?></strong></div></div><div class="stat"><div class="stat-icon">✦</div><div><small>TOTAL MEDIA</small><strong><?=count($rows)?></strong></div></div></div>
<?php if(isset($_GET['saved'])):?><div class="alert">Media berhasil ditambahkan.</div><?php endif;?>
<?php if(isset($_GET['deleted'])):?><div class="alert">Media berhasil dihapus.</div><?php endif;?>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<div class="grid">
<section class="card"><h2>Tambah Video Pembelajaran</h2><p class="help">Masukkan tautan video YouTube. Video akan diputar langsung pada halaman materi siswa.</p><form method="post">
<input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="add"><input type="hidden" name="jenis_media" value="video">
<label>Pilih Materi</label><select name="id_materi" required><option value="">-- Pilih materi --</option><?php foreach($materials as $m):?><option value="<?=$m['id_materi']?>"><?=e($m['judul_materi'])?></option><?php endforeach;?></select>
<label>Judul Video</label><input name="judul_media" maxlength="150" required placeholder="Contoh: Pengenalan Variabel"><label>URL YouTube</label><input type="url" name="url_media" required placeholder="https://www.youtube.com/watch?v=..."><label>Deskripsi</label><textarea name="deskripsi" placeholder="Keterangan singkat video"></textarea><label>Urutan</label><input type="number" name="urutan" min="1" value="1"><button class="btn" type="submit">Simpan Video</button></form></section>
<section class="card"><h2>Tambah Gambar Ilustrasi</h2><p class="help">Format JPG, PNG, atau WEBP. Ukuran maksimal 5 MB.</p><form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="add"><input type="hidden" name="jenis_media" value="gambar">
<label>Pilih Materi</label><select name="id_materi" required><option value="">-- Pilih materi --</option><?php foreach($materials as $m):?><option value="<?=$m['id_materi']?>"><?=e($m['judul_materi'])?></option><?php endforeach;?></select>
<label>Judul Gambar</label><input name="judul_media" maxlength="150" required placeholder="Contoh: Ilustrasi Bentuk Aljabar"><label>File Gambar</label><div class="upload-preview" id="imgPreview"><img id="previewImage" alt="Preview gambar yang dipilih"><div class="preview-caption" id="previewCaption"></div></div><input id="imageInput" type="file" name="file_gambar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required><div class="form-hint">JPG, PNG, atau WEBP · maksimal 5 MB</div><label>Deskripsi / Keterangan</label><textarea name="deskripsi" placeholder="Jelaskan ilustrasi gambar"></textarea><label>Urutan</label><input type="number" name="urutan" min="1" value="1"><button class="btn" type="submit">Upload Gambar</button></form></section>
</div>
<section class="panel"><div class="panel-head"><h2>Daftar Media Saya</h2><span class="sub"><?=count($rows)?> media tersimpan</span></div><?php if(!$rows):?><div class="empty">Belum ada video atau gambar. Tambahkan melalui formulir di atas.</div><?php else:?><div class="table-wrap"><table class="table"><thead><tr><th>Judul Media</th><th>Jenis</th><th>Materi</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><strong><?=e($r['judul_media'])?></strong></td><td><span class="kind"><?=e(ucfirst($r['jenis_media']))?></span></td><td><?=e($r['judul_materi'])?></td><td><?=e(date('d/m/Y',strtotime($r['created_at'])))?></td><td><form method="post" onsubmit="return confirm('Hapus media ini?')" style="margin:0"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id_media" value="<?=$r['id_media']?>"><button class="delete" type="submit">Hapus</button></form></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
</main><script>(function(){const input=document.getElementById("imageInput"),box=document.getElementById("imgPreview"),img=document.getElementById("previewImage"),cap=document.getElementById("previewCaption");if(!input)return;input.addEventListener("change",function(){const file=this.files&&this.files[0];if(!file||!file.type.startsWith("image/")){box.style.display="none";return;}img.src=URL.createObjectURL(file);cap.textContent=file.name+" · "+(file.size/1024/1024).toFixed(2)+" MB";box.style.display="block";});})();</script><script src="/mathlearn/assets/js/theme.js"></script>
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
