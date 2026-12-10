<?php
// Jalankan satu kali untuk membuat admin pertama.
// Setelah admin berhasil dibuat, hapus file ini dari folder proyek.
require_once __DIR__ . '/config/database.php';

$pesan = '';
$berhasil = false;
$adminSudahAda = false;

$cek = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'");
if ($cek) {
    $data = mysqli_fetch_assoc($cek);
    $adminSudahAda = ((int) $data['total'] > 0);
} else {
    exit("Tidak dapat memeriksa akun Admin. Pastikan struktur database sudah diimpor.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminSudahAda) {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $email === '' || $passwordInput === '') {
        $pesan = "Semua kolom wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
    } elseif (strlen($passwordInput) < 8) {
        $pesan = "Password minimal 8 karakter.";
    } else {
        $hash = password_hash($passwordInput, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn,
            "INSERT INTO users (nama, username, email, password, role, status)
             VALUES (?, ?, ?, ?, 'admin', 'aktif')"
        );

        if (!$stmt) {
            $pesan = "Gagal menyiapkan proses pembuatan akun.";
        } else {
            mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $email, $hash);
            if (mysqli_stmt_execute($stmt)) {
                $berhasil = true;
                $adminSudahAda = true;
                $pesan = "Akun Admin berhasil dibuat. Silakan login.";
            } else {
                $pesan = "Gagal membuat akun. Username atau email mungkin sudah digunakan.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Admin | MathLearn</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
<main class="setup-card">
    <div class="brand">
        <div class="brand-mark">M</div>
        <div><h1>MathLearn</h1><p>Pengaturan administrator pertama</p></div>
    </div>

    <?php if ($adminSudahAda): ?>
        <div class="alert alert-success"><?= htmlspecialchars($pesan ?: 'Akun Admin sudah tersedia. Halaman setup dinonaktifkan.', ENT_QUOTES, 'UTF-8') ?></div>
        <a class="btn-primary btn-link" href="login.php">Menuju halaman login</a>
        <p class="security-note">Demi keamanan, hapus file <strong>setup_admin.php</strong> setelah akun Admin dibuat.</p>
    <?php else: ?>
        <h2>Buat akun Admin</h2>
        <p class="muted">Akun ini digunakan untuk mengelola pengguna dan data pembelajaran.</p>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="nama">Nama lengkap</label>
            <input id="nama" name="nama" type="text" required>
            <label for="username">Username</label>
            <input id="username" name="username" type="text" required>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required>
            <label for="password">Password (minimal 8 karakter)</label>
            <input id="password" name="password" type="password" minlength="8" required>
            <button class="btn-primary" type="submit">Buat akun Admin</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
