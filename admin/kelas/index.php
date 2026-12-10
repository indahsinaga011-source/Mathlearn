<?php
require_once __DIR__.'/../../config/database.php'; require_once __DIR__.'/../../config/auth.php'; requireRole('admin');
$flash=$_SESSION['flash']??''; unset($_SESSION['flash']);
$sql="SELECT k.id_kelas,k.nama_kelas,k.tingkat,k.keterangan,k.status status_kelas,ta.nama_tahun_ajaran,ta.semester,ta.status,
(SELECT COUNT(*) FROM anggota_kelas ak WHERE ak.id_kelas=k.id_kelas AND ak.status='aktif') jumlah_siswa,
(SELECT COUNT(*) FROM pengampu p WHERE p.id_kelas=k.id_kelas) jumlah_pengampu
FROM kelas k JOIN tahun_ajaran ta ON ta.id_tahun_ajaran=k.id_tahun_ajaran ORDER BY ta.status DESC,ta.nama_tahun_ajaran DESC,k.nama_kelas";
$result=mysqli_query($conn,$sql); $pageTitle='Manajemen Kelas'; require __DIR__.'/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">AKADEMIK / ROMBONGAN BELAJAR</span><h1>Manajemen Kelas</h1><p>Kelola rombongan belajar dan pantau jumlah siswa serta guru pengampu.</p></div><a class="button-primary" href="tambah.php">＋ Tambah Kelas</a></div>
<?php if($flash):?><div class="flash-message"><?=htmlspecialchars($flash)?></div><?php endif;?>
<section class="panel"><div class="toolbar"><div><h3>Daftar Kelas</h3><p><?= $result?mysqli_num_rows($result):0 ?> kelas terdaftar</p></div><a class="button-secondary" href="../tahun_ajaran/index.php">Kelola Tahun Ajaran →</a></div>
<div class="table-wrap"><table><thead><tr><th>Kelas</th><th>Tingkat</th><th>Tahun Ajaran</th><th>Semester</th><th>Siswa</th><th>Pengampu</th><th>Status TA</th><th>Status Kelas</th><th>Aksi</th></tr></thead><tbody>
<?php if($result&&mysqli_num_rows($result)):while($r=mysqli_fetch_assoc($result)):?>
<tr><td><strong><?=htmlspecialchars($r['nama_kelas'])?></strong><small class="cell-sub"><?=htmlspecialchars($r['keterangan']??'')?></small></td><td><?=htmlspecialchars($r['tingkat'])?></td><td><?=htmlspecialchars($r['nama_tahun_ajaran'])?></td><td><?=htmlspecialchars($r['semester'])?></td><td><strong><?=(int)$r['jumlah_siswa']?></strong> siswa</td><td><?=(int)$r['jumlah_pengampu']?></td><td><span class="status-tag <?=$r['status']==='aktif'?'active':'inactive'?>"><?=ucfirst($r['status'])?></span></td><td><span class="status-tag <?=$r['status_kelas']==='aktif'?'active':'inactive'?>"><?=ucfirst($r['status_kelas'])?></span></td><td><div class="action-group"><a class="action-edit" href="edit.php?id=<?=(int)$r['id_kelas']?>">Edit</a><form method="POST" action="hapus.php" onsubmit="return confirm('Hapus kelas ini? Penempatan siswa pada kelas ini juga akan dihapus.')"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken())?>"><input type="hidden" name="id_kelas" value="<?=(int)$r['id_kelas']?>"><button class="action-delete">Hapus</button></form></div></td></tr>
<?php endwhile;else:?><tr><td colspan="9" class="empty-state">Belum ada kelas. Tambahkan tahun ajaran terlebih dahulu, lalu buat kelas.</td></tr><?php endif;?>
</tbody></table></div></section>
<?php require __DIR__.'/../includes/footer.php';?>
