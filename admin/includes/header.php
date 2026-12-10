<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | MathLearn Admin</title>
    <link rel="stylesheet" href="/mathlearn/assets/css/admin.css">
<link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
</head>
<body class="admin-body">
<div class="admin-layout">
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand" href="/mathlearn/admin/dashboard.php">
            <span class="brand-mark">M</span>
            <span><strong>MathLearn</strong><small>ADMIN PANEL</small></span>
        </a>
        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="side-nav">
            <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="/mathlearn/admin/dashboard.php"><span class="nav-icon" aria-hidden="true">🏠</span> Dashboard</a>
            <a class="<?= in_array($currentPage, ['index.php','tambah.php','edit.php']) && str_contains($_SERVER['REQUEST_URI'], '/guru/') ? 'active' : '' ?>" href="/mathlearn/admin/guru/index.php"><span class="nav-icon" aria-hidden="true">👨‍🏫</span> Data Guru</a>
            <a class="<?= str_contains($_SERVER['REQUEST_URI'], '/siswa/') ? 'active' : '' ?>" href="/mathlearn/admin/siswa/index.php"><span class="nav-icon" aria-hidden="true">🎓</span> Data Siswa</a>
            <a class="<?= str_contains($_SERVER['REQUEST_URI'], '/kelas/') ? 'active' : '' ?>" href="/mathlearn/admin/kelas/index.php"><span class="nav-icon" aria-hidden="true">🏫</span> Data Kelas</a>
            <a class="<?= str_contains($_SERVER['REQUEST_URI'], '/tahun_ajaran/') ? 'active' : '' ?>" href="/mathlearn/admin/tahun_ajaran/index.php"><span class="nav-icon" aria-hidden="true">📅</span> Tahun Ajaran</a>
            <a href="#" class="nav-disabled" title="Dikembangkan pada tahap berikutnya"><span class="nav-icon" aria-hidden="true">📐</span> Mata Pelajaran <small>Segera</small></a>
        </nav>
        <div class="sidebar-bottom">
            <div class="admin-mini">
                <div class="avatar"><?= strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)) ?></div>
                <div><strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator') ?></strong><small>Administrator</small></div>
            </div>
            <a class="logout-side" href="/mathlearn/logout.php">↪ Keluar dari sistem</a>
        </div>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <button class="menu-toggle" type="button" onclick="document.getElementById('sidebar').classList.toggle('show')">☰</button>
            <div><span class="topbar-kicker">SMA SWASTA KATOLIK CINTA KASIH</span><strong><?= htmlspecialchars($pageTitle) ?></strong></div>
            <div class="topbar-right"><span class="status-dot"></span><span>Administrator</span><a href="/mathlearn/logout.php">Logout</a></div>
        </header>
        <section class="admin-content">
