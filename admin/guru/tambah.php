<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
requireRole('admin');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nip = trim($_POST['nip'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $email === '' || $passwordInput === '') {
        $error = 'Nama, username, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($passwordInput) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            $hash = password_hash($passwordInput, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (nama, username, email, password, role, status) VALUES (?, ?, ?, ?, 'guru', 'aktif')");
            mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $email, $hash);
            if (!mysqli_stmt_execute($stmt)) throw new Exception('Username atau email sudah digunakan.');
            $id_user = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "INSERT INTO guru (id_user, nip, no_hp, alamat) VALUES (?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''))");
            mysqli_stmt_bind_param($stmt, "isss", $id_user, $nip, $no_hp, $alamat);
            if (!mysqli_stmt_execute($stmt)) throw new Exception('Gagal menyimpan profil guru.');
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            $_SESSION['flash'] = 'Akun guru berhasil ditambahkan.';
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Tambah Guru';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">MANAJEMEN PENGGUNA</span><h1>Tambah Guru</h1><p>Buat akun login dan lengkapi profil guru.</p></div><a class="button-secondary" href="index.php">← Kembali</a></div>
<section class="panel form-panel">
    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" class="data-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
        <div class="form-section-title"><h3>Informasi akun</h3><p>Informasi yang digunakan guru untuk masuk ke MathLearn.</p></div>
        <div class="form-grid">
            <div class="field"><label>Nama lengkap *</label><input name="nama" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"></div>
            <div class="field"><label>Username *</label><input name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"></div>
            <div class="field"><label>Email *</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></div>
            <div class="field"><label>Password awal *</label><input type="password" name="password" minlength="8" required><small>Minimal 8 karakter. Berikan password awal kepada guru secara aman.</small></div>
        </div>
        <div class="form-section-title separated"><h3>Informasi profil</h3><p>NIP dan nomor kontak bersifat opsional.</p></div>
        <div class="form-grid">
            <div class="field"><label>NIP</label><input name="nip" value="<?= htmlspecialchars($_POST['nip'] ?? '') ?>"></div>
            <div class="field"><label>Nomor HP</label><input name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"></div>
            <div class="field full"><label>Alamat</label><textarea name="alamat" rows="3"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea></div>
        </div>
        <div class="form-actions"><a class="button-secondary" href="index.php">Batal</a><button class="button-primary" type="submit">Simpan Guru</button></div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
