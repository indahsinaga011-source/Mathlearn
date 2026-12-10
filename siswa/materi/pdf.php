<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('siswa');

$idUser = (int)($_SESSION['id_user'] ?? 0);
$idMateri = (int)($_GET['id'] ?? 0);
$idMedia = (int)($_GET['media'] ?? 0);
$download = isset($_GET['download']) && $_GET['download'] === '1';

$stmt = $conn->prepare('SELECT id_siswa FROM siswa WHERE id_user=? LIMIT 1');
$stmt->bind_param('i', $idUser);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$siswa) { http_response_code(403); exit('Profil siswa tidak ditemukan.'); }
$idSiswa = (int)$siswa['id_siswa'];

$stmt = $conn->prepare("
    SELECT mp.file_media, mp.judul_media, m.judul_materi
    FROM media_pembelajaran mp
    INNER JOIN materi m ON m.id_materi=mp.id_materi
    INNER JOIN subbab sb ON sb.id_subbab=m.id_subbab
    INNER JOIN bab b ON b.id_bab=sb.id_bab
    WHERE mp.id_media=? AND mp.id_materi=? AND mp.jenis_media='dokumen'
      AND m.status='publikasi' AND b.status='publikasi'
      AND (
        NOT EXISTS (SELECT 1 FROM materi_kelas mk0 WHERE mk0.id_materi=m.id_materi)
        OR EXISTS (
          SELECT 1 FROM materi_kelas mk
          INNER JOIN anggota_kelas ak ON ak.id_kelas=mk.id_kelas
          WHERE mk.id_materi=m.id_materi AND ak.id_siswa=? AND ak.status='aktif'
        )
      )
    LIMIT 1
");
$stmt->bind_param('iii', $idMedia, $idMateri, $idSiswa);
$stmt->execute();
$doc = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$doc) { http_response_code(404); exit('Dokumen tidak ditemukan atau tidak tersedia untuk akun Anda.'); }

$relative = $doc['file_media'];
if (strpos($relative, 'uploads/materi_pdf/') !== 0 || strpos($relative, '..') !== false) {
    http_response_code(404); exit('Lokasi dokumen tidak valid.');
}
$base = realpath(__DIR__ . '/../../uploads/materi_pdf');
$full = realpath(__DIR__ . '/../../' . $relative);
if (!$base || !$full || strpos($full, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($full)) {
    http_response_code(404); exit('File PDF tidak ditemukan di server.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
if ($finfo->file($full) !== 'application/pdf') {
    http_response_code(415); exit('File yang diminta bukan PDF.');
}

$safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['judul_media'] ?: 'materi.pdf');
if (strtolower(pathinfo($safeName, PATHINFO_EXTENSION)) !== 'pdf') $safeName .= '.pdf';

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $safeName . '"');
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($full);
exit;
