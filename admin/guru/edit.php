<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
requireRole('admin');

$id = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT g.id_guru, g.nip, g.no_hp, g.alamat, u.id_user, u.nama, u.username, u.email, u.status FROM guru g JOIN users u ON u.id_user=g.id_user WHERE g.id_guru=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$guru = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
if (!$guru) { http_response_code(404); exit('Data guru tidak ditemukan.'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nip = trim($_POST['nip'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $newPassword = $_POST['password'] ?? '';

    if ($nama === '' || $username === '' || $email === '') {
        $error = 'Nama, username, dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif ($newPassword !== '' && strlen($newPassword) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            if ($newPassword !== '') {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "UPDATE users SET nama=?, username=?, email=?, password=? WHERE id_user=? AND role='guru'");
                mysqli_stmt_bind_param($stmt, "ssssi", $nama, $username, $email, $hash, $guru['id_user']);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET nama=?, username=?, email=? WHERE id_user=? AND role='guru'");
                mysqli_stmt_bind_param($stmt, "sssi", $nama, $username, $email, $guru['id_user']);
            }
            if (!mysqli_stmt_execute($stmt)) throw new Exception('Username atau email mungkin sudah digunakan.');
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "UPDATE guru SET nip=NULLIF(?, ''), no_hp=NULLIF(?, ''), alamat=NULLIF(?, '') WHERE id_guru=?");
            mysqli_stmt_bind_param($stmt, "sssi", $nip, $no_hp, $alamat, $id);
            if (!mysqli_stmt_execute($stmt)) throw new Exception('Gagal memperbarui profil guru.');
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            $_SESSION['flash'] = 'Data guru berhasil diperbarui.';
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Edit Guru';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">MANAJEMEN PENGGUNA</span><h1>Edit Guru</h1><p>Perbarui informasi akun dan profil guru.</p></div><a class="button-secondary" href="index.php">← Kembali</a></div>
<section class="panel form-panel">
    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" class="data-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
        <div class="form-section-title"><h3>Informasi akun</h3><p>Kolom bertanda * wajib diisi.</p></div>
        <div class="form-grid">
            <div class="field"><label>Nama lengkap *</label><input name="nama" required value="<?= htmlspecialchars($_POST['nama'] ?? $guru['nama']) ?>"></div>
            <div class="field"><label>Username *</label><input name="username" required value="<?= htmlspecialchars($_POST['username'] ?? $guru['username']) ?>"></div>
            <div class="field"><label>Email *</label><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? $guru['email']) ?>"></div>
            <div class="field"><label>Password baru</label><input type="password" name="password" minlength="8"><small>Kosongkan jika tidak ingin mengganti password.</small></div>
        </div>
        <div class="form-section-title separated"><h3>Informasi profil</h3></div>
        <div class="form-grid">
            <div class="field"><label>NIP</label><input name="nip" value="<?= htmlspecialchars($_POST['nip'] ?? $guru['nip'] ?? '') ?>"></div>
            <div class="field"><label>Nomor HP</label><input name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? $guru['no_hp'] ?? '') ?>"></div>
            <div class="field full"><label>Alamat</label><textarea name="alamat" rows="3"><?= htmlspecialchars($_POST['alamat'] ?? $guru['alamat'] ?? '') ?></textarea></div>
        </div>
        <div class="form-actions"><a class="button-secondary" href="index.php">Batal</a><button class="button-primary" type="submit">Simpan Perubahan</button></div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
