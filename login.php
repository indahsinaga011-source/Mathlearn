<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!empty($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    $roleChoice = $_POST['role'] ?? '';
    $validRoles = ['admin', 'guru', 'siswa'];

    if (!in_array($roleChoice, $validRoles, true)) {
        $error = "Silakan pilih role login terlebih dahulu.";
    } elseif ($identity === '' || $passwordInput === '') {
        $error = "Username/email dan password wajib diisi.";
    } else {
        $sql = "SELECT id_user, nama, username, email, password, role, status
                FROM users
                WHERE (username = ? OR email = ?)
                LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            $error = "Terjadi kesalahan saat memproses login.";
        } else {
            mysqli_stmt_bind_param($stmt, "ss", $identity, $identity);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($user && $user['status'] === 'aktif'
                && $user['role'] === $roleChoice
                && password_verify($passwordInput, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['id_user'] = (int) $user['id_user'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header("Location: index.php");
                exit;
            }

            $error = "Username/email, password, atau role tidak sesuai. Pastikan memilih role yang benar dan akun aktif.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | MathLearn</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .role-picker{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:10px 0 22px}
        .role-option{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:82px;padding:12px 8px;border:1px solid #e0e8f4;border-radius:15px;background:linear-gradient(180deg,#ffffff 0%,#f8fbff 100%);color:#50617a;cursor:pointer;transition:transform .22s ease,border-color .22s ease,background .22s ease,box-shadow .22s ease;text-align:center;overflow:hidden}
        .role-option:hover{border-color:#a9c9ff;background:#f4f8ff;transform:translateY(-2px);box-shadow:0 8px 20px rgba(37,99,235,.09)}
        .role-option input{position:absolute;opacity:0;pointer-events:none}
        .role-icon{width:34px;height:34px;border-radius:11px;display:grid;place-items:center;background:#eef3fb;color:#6b7f9c;transition:background .22s ease,color .22s ease,transform .22s ease}
        .role-icon svg{width:18px;height:18px;display:block;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;fill:none}
        .role-name{font-size:13px;font-weight:750;line-height:1.2;letter-spacing:.1px}
        .role-desc{font-size:10px;color:#8291a8;line-height:1.25}
        .role-option:has(input:checked){border:1.5px solid #2878f0;background:linear-gradient(145deg,#f3f8ff 0%,#e8f1ff 100%);color:#175fd0;box-shadow:0 7px 18px rgba(37,99,235,.13),inset 0 0 0 1px rgba(255,255,255,.8);transform:translateY(-1px)}
        .role-option:has(input:checked) .role-icon{background:#d9e9ff;color:#1769e8;transform:scale(1.04)}
        .role-option:has(input:checked) .role-desc{color:#6482ad}
        .role-option:has(input:checked)::after{content:'✓';position:absolute;top:7px;right:7px;width:17px;height:17px;border-radius:50%;display:grid;place-items:center;background:#2878f0;color:#fff;font-size:10px;font-weight:800;box-shadow:0 2px 6px rgba(37,99,235,.18)}
        .role-option:has(input:focus-visible){outline:3px solid rgba(37,99,235,.25);outline-offset:3px}
        @media(max-width:480px){.role-picker{gap:7px}.role-option{min-height:76px;padding:9px 4px;border-radius:12px}.role-icon{width:30px;height:30px}.role-name{font-size:12px}.role-desc{font-size:9px}}
        @media(prefers-reduced-motion:reduce){.role-option,.role-icon{transition:none}}
    </style>
</head>
<body class="login-body">
<main class="login-shell">
    <section class="login-card">
        <div class="brand">
            <div class="brand-mark">M</div>
            <div>
                <h1>MathLearn</h1>
                <p>Interactive Mathematics Learning</p>
            </div>
        </div>

        <div class="login-intro">
            <span class="eyebrow">SMA SWASTA KATOLIK CINTA KASIH</span>
            <h2>Selamat datang kembali!</h2>
            <p>Masuk untuk melanjutkan pembelajaran Matematika kelas X.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="on">
            <label>Masuk sebagai</label>
            <div class="role-picker" role="radiogroup" aria-label="Pilih role akun">
                <label class="role-option">
                    <input type="radio" name="role" value="admin" required <?= (($_POST['role'] ?? '') === 'admin') ? 'checked' : '' ?>>
                    <span class="role-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3.5 19 6v5.1c0 4.1-2.8 7.4-7 9.4-4.2-2-7-5.3-7-9.4V6l7-2.5Z"/><path d="m9 12 2 2 4-4"/></svg></span>
                    <span class="role-name">Admin</span>
                    <span class="role-desc">Pengelola sistem</span>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="guru" required <?= (($_POST['role'] ?? '') === 'guru') ? 'checked' : '' ?>>
                    <span class="role-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3.5 9.5 12 5l8.5 4.5L12 14 3.5 9.5Z"/><path d="M7 11.4v4.1c2.8 2.1 7.2 2.1 10 0v-4.1M20.5 9.5v5"/><path d="M19.5 15.5v3"/></svg></span>
                    <span class="role-name">Guru</span>
                    <span class="role-desc">Pengajar</span>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="siswa" required <?= (($_POST['role'] ?? '') === 'siswa') ? 'checked' : '' ?>>
                    <span class="role-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 4.5h14v15H5z"/><path d="M8 7.5h8M8 10.5h8M8 13.5h5"/><path d="M7.5 17h9"/></svg></span>
                    <span class="role-name">Siswa</span>
                    <span class="role-desc">Peserta belajar</span>
                </label>
            </div>

            <label for="username">Username atau email</label>
            <input id="username" name="username" type="text"
                   placeholder="Masukkan username atau email"
                   value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   autocomplete="username" required>

            <label for="password">Password</label>
            <input id="password" name="password" type="password"
                   placeholder="Masukkan password"
                   autocomplete="current-password" required>

            <button class="btn-primary" type="submit">Masuk ke MathLearn <span>→</span></button>
        </form>

        <div class="login-note">
            <span class="note-dot"></span>
            Akses tersedia untuk Admin, Guru, dan Siswa
        </div>
        <footer>Media Pembelajaran Matematika Interaktif · Kelas X</footer>
    </section>

    <aside class="login-art">
        <div class="art-label">BELAJAR MATEMATIKA DENGAN CARA BARU</div>
        <div class="math-orbit orbit-one">π</div>
        <div class="math-orbit orbit-two">∑</div>
        <div class="math-orbit orbit-three">√x</div>
        <div class="art-content">
            <div class="art-chip">EXPLORE · LEARN · PRACTICE</div>
            <h2>Pahami konsep.<br><em>Temukan solusinya.</em></h2>
            <p>Jelajahi materi, video pembelajaran, visualisasi, dan latihan matematika dalam satu platform.</p>
            <div class="art-equation">f(x) = ax² + bx + c</div>
        </div>
        <div class="art-footer">MATHLEARN <span>•</span> LEARNING PLATFORM</div>
    </aside>
</main>
</body>
</html>
