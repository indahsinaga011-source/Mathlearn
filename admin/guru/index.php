<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
requireRole('admin');

$keyword = trim($_GET['q'] ?? '');
$sql = "SELECT g.id_guru, g.nip, g.no_hp, u.id_user, u.nama, u.username, u.email, u.status
        FROM guru g INNER JOIN users u ON u.id_user = g.id_user";
if ($keyword !== '') {
    $sql .= " WHERE u.nama LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR g.nip LIKE ?";
}
$sql .= " ORDER BY u.nama ASC";

$stmt = mysqli_prepare($conn, $sql);
if ($keyword !== '') {
    $like = "%{$keyword}%";
    mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$pageTitle = 'Manajemen Guru';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
    <div><span class="eyebrow">MANAJEMEN PENGGUNA</span><h1>Data Guru</h1><p>Kelola akun dan informasi guru yang menggunakan MathLearn.</p></div>
    <a class="button-primary" href="tambah.php">＋ Tambah Guru</a>
</div>

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="flash-message"><?= htmlspecialchars($_SESSION['flash']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<section class="panel">
    <div class="toolbar">
        <div><h3>Daftar Guru</h3><p><?= mysqli_num_rows($result) ?> data ditemukan</p></div>
        <form method="GET" class="search-form"><input type="search" name="q" placeholder="Cari nama, username, email, NIP..." value="<?= htmlspecialchars($keyword) ?>"><button type="submit">Cari</button><?php if ($keyword !== ''): ?><a href="index.php">Reset</a><?php endif; ?></form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No.</th><th>Nama Guru</th><th>Username</th><th>Email</th><th>NIP</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (mysqli_num_rows($result) > 0): $no=1; while ($guru = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($guru['nama']) ?></strong><small class="cell-sub"><?= htmlspecialchars($guru['no_hp'] ?? '-') ?></small></td>
                    <td><?= htmlspecialchars($guru['username']) ?></td>
                    <td><?= htmlspecialchars($guru['email'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($guru['nip'] ?? '-') ?></td>
                    <td><span class="status-tag <?= $guru['status'] === 'aktif' ? 'active' : 'inactive' ?>"><?= ucfirst($guru['status']) ?></span></td>
                    <td><div class="action-group"><a class="action-edit" href="kelola_kelas.php?id=<?= (int)$guru['id_guru'] ?>">Kelola Kelas</a><a class="action-edit" href="edit.php?id=<?= (int)$guru['id_guru'] ?>">Edit</a>
                    <form method="POST" action="hapus.php" onsubmit="return confirm('Nonaktifkan akun guru ini? Akun dan riwayatnya tetap disimpan.');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                        <input type="hidden" name="id_guru" value="<?= (int)$guru['id_guru'] ?>">
                        <button class="action-delete" type="submit"><?= $guru['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form></div></td>
                </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="7" class="empty-state">Belum ada data guru. Klik “Tambah Guru” untuk membuat akun pertama.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php mysqli_stmt_close($stmt); require __DIR__ . '/../includes/footer.php'; ?>
