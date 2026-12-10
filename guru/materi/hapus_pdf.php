<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('guru');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
verifyCsrf();

$idUser = (int)($_SESSION['id_user'] ?? 0);
$stmt = $conn->prepare('SELECT id_guru FROM guru WHERE id_user=? LIMIT 1');
$stmt->bind_param('i', $idUser);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$guru) { http_response_code(403); exit('Profil guru tidak ditemukan.'); }
$idGuru = (int)$guru['id_guru'];
$idMedia = (int)($_POST['id_media'] ?? 0);

$stmt = $conn->prepare("
    SELECT mp.file_media, mp.id_media
    FROM media_pembelajaran mp
    INNER JOIN materi m ON m.id_materi=mp.id_materi
    WHERE mp.id_media=? AND mp.jenis_media='dokumen' AND m.id_guru=?
    LIMIT 1
");
$stmt->bind_param('ii', $idMedia, $idGuru);
$stmt->execute();
$file = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$file) {
    $_SESSION['pdf_flash'] = 'File PDF tidak ditemukan atau bukan milik materi Anda.';
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare("DELETE FROM media_pembelajaran WHERE id_media=?");
$stmt->bind_param('i', $idMedia);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    $relative = $file['file_media'];
    if (strpos($relative, 'uploads/materi_pdf/') === 0) {
        $full = realpath(__DIR__ . '/../../' . $relative);
        $base = realpath(__DIR__ . '/../../uploads/materi_pdf');
        if ($full && $base && strpos($full, $base . DIRECTORY_SEPARATOR) === 0 && is_file($full)) {
            @unlink($full);
        }
    }
    $_SESSION['pdf_flash'] = 'File PDF berhasil dihapus.';
} else {
    $_SESSION['pdf_flash'] = 'File PDF gagal dihapus dari database.';
}
header('Location: index.php');
exit;
