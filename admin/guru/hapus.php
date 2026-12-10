<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
verifyCsrf();

$id = (int)($_POST['id_guru'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT u.id_user, u.status FROM guru g JOIN users u ON u.id_user=g.id_user WHERE g.id_guru=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row) {
    $_SESSION['flash'] = 'Data guru tidak ditemukan.';
    header('Location: index.php');
    exit;
}

$newStatus = $row['status'] === 'aktif' ? 'nonaktif' : 'aktif';
$stmt = mysqli_prepare($conn, "UPDATE users SET status=? WHERE id_user=? AND role='guru'");
mysqli_stmt_bind_param($stmt, "si", $newStatus, $row['id_user']);
if (mysqli_stmt_execute($stmt)) {
    $_SESSION['flash'] = $newStatus === 'aktif' ? 'Akun guru berhasil diaktifkan.' : 'Akun guru berhasil dinonaktifkan.';
} else {
    $_SESSION['flash'] = 'Gagal mengubah status akun guru.';
}
mysqli_stmt_close($stmt);
header('Location: index.php');
exit;
