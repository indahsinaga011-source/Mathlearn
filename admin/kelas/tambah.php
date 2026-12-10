<?php
require_once __DIR__.'/../../config/database.php';require_once __DIR__.'/../../config/auth.php';requireRole('admin');
$error='';$ta=mysqli_query($conn,"SELECT id_tahun_ajaran,nama_tahun_ajaran,semester FROM tahun_ajaran ORDER BY status DESC,nama_tahun_ajaran DESC");
if($_SERVER['REQUEST_METHOD']==='POST'){verifyCsrf();$nama=trim($_POST['nama_kelas']??'');$tingkat=trim($_POST['tingkat']??'X');$idta=(int)($_POST['id_tahun_ajaran']??0);$ket=trim($_POST['keterangan']??'');
if($nama===''||$idta<1)$error='Nama kelas dan tahun ajaran wajib dipilih.';
else{$st=mysqli_prepare($conn,"INSERT INTO kelas(nama_kelas,tingkat,id_tahun_ajaran,keterangan,status) VALUES(?,?,?,NULLIF(?,''),'aktif')");mysqli_stmt_bind_param($st,'ssis',$nama,$tingkat,$idta,$ket);if(mysqli_stmt_execute($st)){$_SESSION['flash']='Kelas berhasil ditambahkan.';header('Location:index.php');exit;}else $error='Kelas tersebut sudah terdaftar pada tahun ajaran ini atau data tidak valid.';mysqli_stmt_close($st);}}
$pageTitle='Tambah Kelas';require __DIR__.'/../includes/header.php';?>
<div class="page-heading"><div><span class="eyebrow">AKADEMIK</span><h1>Tambah Kelas</h1><p>Daftarkan rombongan belajar baru.</p></div><a class="button-secondary" href="index.php">← Kembali</a></div>
<section class="panel form-panel"><?php if($error):?><div class="alert-error"><?=htmlspecialchars($error)?></div><?php endif;?><?php if(!$ta||mysqli_num_rows($ta)===0):?><div class="info-note"><strong>Tahun ajaran belum tersedia.</strong><p>Tambahkan tahun ajaran sebelum membuat kelas.</p><a class="button-primary" href="../tahun_ajaran/index.php">Kelola Tahun Ajaran</a></div><?php else:?>
<form method="POST" class="data-form"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken())?>"><div class="form-grid">
<div class="field"><label>Nama kelas *</label><input name="nama_kelas" required placeholder="Contoh: X-1" value="<?=htmlspecialchars($_POST['nama_kelas']??'')?>"></div>
<div class="field"><label>Tingkat *</label><select name="tingkat"><option>X</option><option>XI</option><option>XII</option></select></div>
<div class="field"><label>Tahun ajaran & semester *</label><select name="id_tahun_ajaran" required><option value="">-- Pilih --</option><?php while($t=mysqli_fetch_assoc($ta)):?><option value="<?=$t['id_tahun_ajaran']?>"><?=htmlspecialchars($t['nama_tahun_ajaran'].' · '.$t['semester'])?></option><?php endwhile;?></select></div>
<div class="field full"><label>Keterangan</label><textarea name="keterangan" rows="3" placeholder="Catatan kelas (opsional)"><?=htmlspecialchars($_POST['keterangan']??'')?></textarea></div></div><div class="form-actions"><a class="button-secondary" href="index.php">Batal</a><button class="button-primary">Simpan Kelas</button></div></form><?php endif;?></section>
<?php require __DIR__.'/../includes/footer.php';?>
