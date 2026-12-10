<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
requireRole('admin');

/** Count safely while keeping the dashboard usable if a schema migration is pending. */
function dashboardCount(mysqli $conn, string $sql): int {
    $result = mysqli_query($conn, $sql);
    if (!$result) return 0;
    $row = mysqli_fetch_row($result);
    mysqli_free_result($result);
    return (int)($row[0] ?? 0);
}

$totalGuru = dashboardCount($conn, "SELECT COUNT(*) FROM guru g INNER JOIN users u ON u.id_user=g.id_user WHERE u.status='aktif'");
$totalSiswa = dashboardCount($conn, "SELECT COUNT(*) FROM siswa s INNER JOIN users u ON u.id_user=s.id_user WHERE u.status='aktif'");
// Status kelas tersedia pada migrasi status_kelas. Jika migrasi belum diterapkan,
// dashboard tetap menampilkan jumlah kelas tanpa status (fallback).
$totalKelasAktif = dashboardCount($conn, "SELECT COUNT(*) FROM kelas WHERE status='aktif'");
if ($totalKelasAktif === 0) {
    $checkStatusKelas = mysqli_query($conn, "SHOW COLUMNS FROM kelas LIKE 'status'");
    if ($checkStatusKelas && mysqli_num_rows($checkStatusKelas) === 0) {
        $totalKelasAktif = dashboardCount($conn, "SELECT COUNT(*) FROM kelas");
    }
}
$totalMateriPublikasi = dashboardCount($conn, "SELECT COUNT(*) FROM materi WHERE status='publikasi'");
$totalAdmin = dashboardCount($conn, "SELECT COUNT(*) FROM users WHERE role='admin' AND status='aktif'");
$totalTahunAjaranAktif = dashboardCount($conn, "SELECT COUNT(*) FROM tahun_ajaran WHERE status='aktif'");

$recent = mysqli_query($conn,
    "SELECT u.nama, u.role, u.created_at, u.status
     FROM users u ORDER BY u.created_at DESC, u.id_user DESC LIMIT 6"
);

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">RINGKASAN SISTEM</span>
        <h1>Selamat datang, <?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?>!</h1>
        <p>Pantau pengguna dan aktivitas pembelajaran MathLearn dari satu tempat.</p>
    </div>
    <div class="date-chip"><?= date('d M Y') ?></div>
</div>

<div class="welcome-banner">
    <div>
        <span class="banner-label">MATHLEARN · ADMINISTRATOR</span>
        <h2>Kelola pembelajaran dengan lebih terarah.</h2>
        <p>Kelola akun guru dan siswa, kelas, serta tahun ajaran agar kegiatan pembelajaran Matematika kelas X berjalan terorganisir.</p>
        <a href="/mathlearn/admin/siswa/index.php" class="banner-link">Kelola data siswa <span>→</span></a>
    </div>
    <div class="banner-art" aria-hidden="true"><span>∑</span><b>π</b><i>√x</i></div>
</div>

<div class="section-title"><div><h2>Statistik sistem</h2><p>Ringkasan data utama yang dihitung langsung dari database MathLearn.</p></div></div>
<div class="stats-grid">
    <article class="stat-card"><div class="stat-top"><span>Guru Aktif</span><span class="stat-icon blue">♙</span></div><strong><?= $totalGuru ?></strong><small>Akun guru dengan status aktif</small></article>
    <article class="stat-card"><div class="stat-top"><span>Siswa Aktif</span><span class="stat-icon cyan">♧</span></div><strong><?= $totalSiswa ?></strong><small>Akun siswa dengan status aktif</small></article>
    <article class="stat-card"><div class="stat-top"><span>Kelas Aktif</span><span class="stat-icon violet">▤</span></div><strong><?= $totalKelasAktif ?></strong><small>Kelas yang tersedia</small></article>
    <article class="stat-card"><div class="stat-top"><span>Materi Terpublikasi</span><span class="stat-icon orange">∑</span></div><strong><?= $totalMateriPublikasi ?></strong><small>Materi yang siap dipelajari siswa</small></article>
</div>

<div class="dashboard-columns">
    <section class="panel">
        <div class="panel-heading"><div><h3>Aktivitas akun terbaru</h3><p>Enam akun terakhir yang dibuat, termasuk statusnya.</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama pengguna</th><th>Role</th><th>Status</th><th>Tanggal</th></tr></thead>
                <tbody>
                <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($recent)): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($row['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><span class="role-tag role-<?= htmlspecialchars(strtolower($row['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($row['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><span class="status-tag <?= ($row['status'] ?? '') === 'aktif' ? 'active' : 'inactive' ?>"><?= htmlspecialchars(ucfirst($row['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= !empty($row['created_at']) ? date('d/m/Y', strtotime($row['created_at'])) : '-' ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="empty-state">Belum ada data pengguna tambahan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <aside class="panel quick-panel">
        <div class="panel-heading"><div><h3>Akses cepat</h3><p>Shortcut untuk pengelolaan utama.</p></div></div>
        <a class="quick-link" href="/mathlearn/admin/guru/tambah.php"><span class="quick-symbol">＋</span><span><strong>Tambah Guru</strong><small>Buat akun guru baru</small></span><b>→</b></a>
        <a class="quick-link" href="/mathlearn/admin/siswa/index.php"><span class="quick-symbol teal">♧</span><span><strong>Data Siswa</strong><small>Lihat dan kelola akun siswa</small></span><b>→</b></a>
        <a class="quick-link" href="/mathlearn/admin/kelas/index.php"><span class="quick-symbol violet">▤</span><span><strong>Data Kelas</strong><small>Kelola kelas dan penempatan</small></span><b>→</b></a>
        <a class="quick-link" href="/mathlearn/admin/tahun_ajaran/index.php"><span class="quick-symbol orange">◷</span><span><strong>Tahun Ajaran</strong><small>Atur tahun ajaran aktif</small></span><b>→</b></a>
        <div class="info-note"><strong>Informasi sistem</strong><p><?= $totalTahunAjaranAktif ?> tahun ajaran aktif · <?= $totalAdmin ?> akun administrator aktif. Materi yang dihitung adalah materi berstatus publikasi.</p></div>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
