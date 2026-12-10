<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
requireRole('admin');
$q=trim($_GET['q']??'');
$sql="SELECT s.id_siswa,s.nis,u.nama,u.username,u.email,u.status,k.nama_kelas
FROM siswa s JOIN users u ON u.id_user=s.id_user
LEFT JOIN anggota_kelas ak ON ak.id_siswa=s.id_siswa AND ak.status='aktif'
LEFT JOIN kelas k ON k.id_kelas=ak.id_kelas";
if($q!=='') $sql.=" WHERE u.nama LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR s.nis LIKE ?";
$sql.=" ORDER BY u.nama";
$stmt=mysqli_prepare($conn,$sql);
if($q!==''){ $like="%$q%"; mysqli_stmt_bind_param($stmt,'ssss',$like,$like,$like,$like); }
mysqli_stmt_execute($stmt); $result=mysqli_stmt_get_result($stmt);
$pageTitle='Manajemen Siswa'; require __DIR__.'/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">MANAJEMEN PENGGUNA</span><h1>Data Siswa</h1><p>Kelola akun, identitas, dan penempatan kelas siswa MathLearn.</p></div><a class="button-primary" href="tambah.php">＋ Tambah Siswa</a></div>
<?php if(!empty($_SESSION['flash'])): ?><div class="flash-message"><?= htmlspecialchars($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<section class="panel"><div class="toolbar"><div><h3>Daftar Siswa</h3><p><?= mysqli_num_rows($result) ?> data ditemukan</p></div><form method="GET" class="search-form"><input type="search" name="q" placeholder="Cari nama, username, email, atau NIS..." value="<?= htmlspecialchars($q) ?>"><button>Cari</button><?php if($q!==''): ?><a href="index.php">Reset</a><?php endif; ?></form></div>
<div class="table-wrap"><table><thead><tr><th>No.</th><th>Nama Siswa</th><th>Username</th><th>NIS</th><th>Kelas</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if(mysqli_num_rows($result)): $no=1; while($r=mysqli_fetch_assoc($result)): ?><tr><td><?= $no++ ?></td><td><strong><?= htmlspecialchars($r['nama']) ?></strong><small class="cell-sub"><?= htmlspecialchars($r['email']??'-') ?></small></td><td><?= htmlspecialchars($r['username']) ?></td><td><?= htmlspecialchars($r['nis']) ?></td><td><?= htmlspecialchars($r['nama_kelas']??'Belum ditentukan') ?></td><td><span class="status-tag <?= $r['status']==='aktif'?'active':'inactive' ?>"><?= ucfirst($r['status']) ?></span></td><td><div class="action-group"><a class="action-edit" href="edit.php?id=<?= (int)$r['id_siswa'] ?>">Edit</a><form method="POST" action="status.php" onsubmit="return confirm('Ubah status akun siswa ini?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>"><input type="hidden" name="id_siswa" value="<?= (int)$r['id_siswa'] ?>"><button class="action-delete"><?= $r['status']==='aktif'?'Nonaktifkan':'Aktifkan' ?></button></form></div></td></tr><?php endwhile; else: ?><tr><td colspan="7" class="empty-state">Belum ada data siswa. Klik Tambah Siswa untuk membuat akun pertama.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php mysqli_stmt_close($stmt); require __DIR__.'/../includes/footer.php'; ?>