<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin(): void {
    if (empty($_SESSION['id_user'])) {
        header("Location: /mathlearn/login.php");
        exit;
    }
}

function requireRole($roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', (array)$roles, true)) {
        header("Location: /mathlearn/index.php");
        exit;
    }
}

function redirectDashboard(): void {
    if (empty($_SESSION['id_user'])) {
        header("Location: /mathlearn/login.php");
        exit;
    }
    $destinations = [
        'admin' => '/mathlearn/admin/dashboard.php',
        'guru'  => '/mathlearn/guru/dashboard.php',
        'siswa' => '/mathlearn/siswa/dashboard.php'
    ];
    $role = $_SESSION['role'] ?? '';
    if (!isset($destinations[$role])) {
        $_SESSION = [];
        session_destroy();
        header("Location: /mathlearn/login.php");
        exit;
    }
    header("Location: " . $destinations[$role]);
    exit;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Permintaan tidak valid atau sesi telah berakhir. Silakan kembali dan coba lagi.');
    }
}
