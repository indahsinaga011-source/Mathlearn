<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guru');

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$namaGuru = h($_SESSION['nama'] ?? 'Guru');
$idUser = (int)($_SESSION['id_user'] ?? 0);
$idGuru = 0;
$profile = $conn->prepare('SELECT id_guru FROM guru WHERE id_user=? LIMIT 1');
$profile->bind_param('i', $idUser);
$profile->execute();
$profileRow = $profile->get_result()->fetch_assoc();
$profile->close();
if ($profileRow) $idGuru = (int)$profileRow['id_guru'];

function dashboardCount(mysqli $conn, string $sql, int $idGuru): int {
    try {
        $stmt = $conn->prepare($sql);
        if (!$stmt) return 0;
        $stmt->bind_param('i', $idGuru);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        $stmt->close();
        return (int)($row[0] ?? 0);
    } catch (Throwable $e) { return 0; }
}
$totalMateri = dashboardCount($conn, 'SELECT COUNT(*) FROM materi WHERE id_guru=?', $idGuru);
$totalMedia = dashboardCount($conn, 'SELECT COUNT(*) FROM media_pembelajaran mp JOIN materi m ON m.id_materi=mp.id_materi WHERE m.id_guru=?', $idGuru);
$totalSimulasi = dashboardCount($conn, 'SELECT COUNT(*) FROM simulasi_pembelajaran WHERE id_guru=? AND status="publikasi"', $idGuru);
$totalKuis = dashboardCount($conn, 'SELECT COUNT(*) FROM kuis WHERE id_guru=?', $idGuru);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Guru | MathLearn</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
:root{--dash-ink:#19375f;--dash-muted:#7889a5;--dash-line:#e5ebf7;--dash-bg:#f3f6fc;--dash-indigo:#5c5ff2;--sidebar:#18366d;--sidebar2:#21447f}
*{box-sizing:border-box}.dashboard-body{margin:0;background:var(--dash-bg);font-family:inherit;color:var(--dash-ink)}
.teacher-sidebar{position:fixed;inset:0 auto 0 0;width:245px;background:linear-gradient(180deg,var(--sidebar),var(--sidebar2));color:#fff;display:flex;flex-direction:column;padding:22px 15px 16px;z-index:30;box-shadow:8px 0 28px #16376512}
.sidebar-brand{display:flex;align-items:center;gap:11px;text-decoration:none;color:#fff;padding:2px 8px 25px}.sidebar-brand .brand-mark{width:40px;height:40px;border-radius:13px;display:grid;place-items:center;background:#16a8e0;color:white;font-weight:900;font-size:20px;box-shadow:0 7px 20px #11a7dd40}.brand-name{font-weight:900;font-size:15px}.brand-sub{font-size:9px;letter-spacing:.6px;color:#a9c5ef;margin-top:3px}
.sidebar-label{font-size:9px;letter-spacing:1.3px;font-weight:900;color:#8ca9d7;padding:0 10px 10px}.sidebar-nav{display:flex;flex-direction:column;gap:5px}.sidebar-nav a{display:flex;align-items:center;gap:11px;padding:11px 12px;border-radius:11px;color:#c8d8f4;text-decoration:none;font-size:11px;font-weight:750;transition:background .18s,color .18s,transform .18s}.sidebar-nav a:hover{background:#ffffff12;color:#fff;transform:translateX(2px)}.sidebar-nav a.active{background:linear-gradient(100deg,#3f69b4,#5279c8);color:#fff;box-shadow:0 6px 16px #112e5b28}.nav-ico{width:20px;text-align:center;font-size:15px;flex-shrink:0}.sidebar-divider{height:1px;background:#ffffff1b;margin:17px 8px}.sidebar-profile{margin-top:auto;display:flex;align-items:center;gap:9px;padding:10px;background:#ffffff0c;border:1px solid #ffffff13;border-radius:12px}.profile-avatar{width:34px;height:34px;border-radius:10px;background:#dbe8ff;color:#315da5;display:grid;place-items:center;font-weight:900;font-size:12px}.profile-name{font-size:10px;font-weight:800;color:#fff;line-height:1.4}.profile-role{font-size:9px;color:#aac4ec;margin-top:2px}.sidebar-logout{display:flex;align-items:center;gap:8px;padding:12px 10px 2px;color:#c7d8f2;text-decoration:none;font-size:10px;font-weight:800}
.teacher-main{margin-left:245px;min-height:100vh}.topbar{height:70px;padding:0 28px;background:#fff;border-bottom:1px solid #e8eef8;display:flex;align-items:center;justify-content:flex-end;position:sticky;top:0;z-index:10}.topbar-user{display:flex;align-items:center;gap:13px;color:#72829c;font-size:11px}.topbar-user a{color:#365c94;text-decoration:none;font-weight:800}.role-pill{padding:6px 10px;border-radius:20px;background:#edf3ff;color:#3472d6;font-size:10px;font-weight:800}.mobile-menu{display:none}
.dashboard-wrap{width:min(1200px,94%);margin:28px auto 48px}.teacher-hero{position:relative;overflow:hidden;border-radius:25px;padding:34px clamp(24px,4vw,48px);color:white;background:radial-gradient(circle at 88% 20%,#31b7db70 0,transparent 28%),linear-gradient(115deg,#173e79 0%,#2564b8 55%,#1599bd 100%);box-shadow:0 18px 40px #17579b20;min-height:190px;display:flex;align-items:center}.teacher-hero:before,.teacher-hero:after{content:"";position:absolute;border:1px solid #ffffff20;border-radius:50%;pointer-events:none}.teacher-hero:before{width:300px;height:300px;right:-60px;top:-150px}.teacher-hero:after{width:220px;height:220px;right:-20px;top:-110px}.hero-copy{position:relative;z-index:2;max-width:720px}.hero-kicker{font-size:10px;font-weight:900;letter-spacing:1.8px;color:#c3e9ff;text-transform:uppercase}.teacher-hero h1{font-size:clamp(25px,3.2vw,36px);letter-spacing:-1.1px;line-height:1.2;margin:12px 0 10px;color:white}.teacher-hero p{margin:0;color:#d8edff;font-size:12px;line-height:1.8;max-width:650px}.hero-equation{position:absolute;right:8%;top:50%;transform:translateY(-50%) rotate(5deg);z-index:1;border:1px solid #ffffff35;background:#ffffff13;backdrop-filter:blur(10px);border-radius:18px;padding:18px 22px;color:#fff;font-size:25px;font-weight:900;box-shadow:0 15px 35px #102e5b20}.hero-equation small{display:block;font-size:8px;letter-spacing:1.4px;color:#c9ecff;margin-bottom:7px}
.stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin:20px 0 30px}.stat-card{display:flex;align-items:center;gap:13px;background:#fff;border:1px solid var(--dash-line);border-radius:17px;padding:17px 18px;box-shadow:0 7px 22px #203c6a06}.stat-icon{width:43px;height:43px;border-radius:14px;display:grid;place-items:center;font-size:20px;flex-shrink:0}.stat-icon.blue{background:#edf3ff;color:#4476e8}.stat-icon.purple{background:#f0edff;color:#7161ed}.stat-icon.teal{background:#e7fbf8;color:#17a79b}.stat-icon.orange{background:#fff5e7;color:#df9639}.stat-card small{display:block;color:#8998b0;font-size:9px;font-weight:900;letter-spacing:.7px}.stat-card strong{display:block;color:var(--dash-ink);font-size:22px;margin-top:4px;letter-spacing:-.5px}
.section-head{display:flex;justify-content:space-between;align-items:end;gap:15px;margin:0 0 16px}.section-head h2{margin:0;color:var(--dash-ink);font-size:20px;letter-spacing:-.5px}.section-head p{margin:6px 0 0;color:var(--dash-muted);font-size:11px}.workspace-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.workspace-card{position:relative;overflow:hidden;display:flex;flex-direction:column;min-height:205px;background:white;border:1px solid var(--dash-line);border-radius:20px;padding:22px;text-decoration:none;color:inherit;transition:transform .2s,box-shadow .2s,border-color .2s}.workspace-card:hover{transform:translateY(-4px);box-shadow:0 16px 35px #223d7012;border-color:#d4dcff}.workspace-card:focus-visible{outline:3px solid #7375f5;outline-offset:3px}.workspace-card:before{content:"";position:absolute;top:0;left:0;width:100%;height:4px;background:var(--accent)}.card-top{display:flex;align-items:center;justify-content:space-between;gap:10px}.card-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:15px;background:var(--icon-bg);color:var(--accent);font-size:22px}.card-number{color:#a0aec2;font-size:10px;font-weight:900;letter-spacing:1px}.workspace-card h3{margin:17px 0 8px;color:var(--dash-ink);font-size:16px;letter-spacing:-.3px}.workspace-card p{margin:0;color:var(--dash-muted);font-size:11px;line-height:1.8;max-width:390px}.card-bottom{display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:17px;color:var(--accent);font-size:10px;font-weight:900}.card-bottom .arrow{width:28px;height:28px;border-radius:9px;background:var(--icon-bg);display:grid;place-items:center;font-size:14px;transition:transform .2s}.workspace-card:hover .arrow{transform:translateX(3px)}.material-card{--accent:#3978e6;--icon-bg:#edf3ff}.media-card{--accent:#11a99b;--icon-bg:#e9faf7}.simulation-card{--accent:#7b61ed;--icon-bg:#f1edff}.quiz-card{--accent:#e29a39;--icon-bg:#fff5e7}.dashboard-footer{margin-top:24px;padding:14px 17px;border-radius:13px;background:#eaf0ff;color:#6e7fa1;font-size:10px;display:flex;gap:9px;align-items:center}
@media(max-width:1050px){.teacher-sidebar{width:220px}.teacher-main{margin-left:220px}.stat-grid{grid-template-columns:repeat(2,1fr)}.hero-equation{right:5%;font-size:21px}.teacher-hero{padding-right:230px}}
@media(max-width:720px){.teacher-sidebar{width:245px;transform:translateX(-100%);transition:transform .22s;box-shadow:15px 0 35px #132d5a35}.teacher-sidebar.open{transform:translateX(0)}.teacher-main{margin-left:0}.topbar{height:62px;justify-content:space-between;padding:0 16px}.mobile-menu{display:grid;place-items:center;border:0;background:#edf2ff;color:#315da5;border-radius:10px;width:38px;height:38px;font-size:18px;cursor:pointer}.topbar-user{gap:8px;font-size:9px}.dashboard-wrap{margin-top:20px}.teacher-hero{padding:25px;min-height:170px}.hero-equation{display:none}.teacher-hero h1{font-size:25px}.stat-grid{gap:10px}.stat-card{padding:13px}.stat-icon{width:38px;height:38px}.stat-card strong{font-size:19px}.workspace-grid{grid-template-columns:1fr}.workspace-card{min-height:180px}.section-head h2{font-size:18px}}

/* Dashboard Guru visual refresh — match the MathLearn student dashboard shell */
.dashboard-body{font-family:'Plus Jakarta Sans','Segoe UI',Arial,sans-serif!important;background:#f6f7ff;color:#182849}
.teacher-sidebar{width:230px;padding:25px 17px 17px;background:linear-gradient(180deg,#142849 0%,#18365d 100%);box-shadow:8px 0 28px #1428490b}
.teacher-main{margin-left:230px}
.sidebar-brand{padding:0 8px 28px;gap:12px}
.sidebar-brand .brand-mark{width:43px;height:43px;border-radius:14px;background:linear-gradient(135deg,#6b70ff,#37c7c0);box-shadow:0 9px 22px #535be75c;font-size:22px}
.brand-name{font-size:18px;letter-spacing:-.45px}.brand-sub{font-size:9px;letter-spacing:.65px}
.sidebar-label{font-size:10px;letter-spacing:1.4px;padding:10px 12px 9px;color:#91a5c4}
.sidebar-nav{gap:7px}.sidebar-nav a{gap:11px;padding:9px 10px;border-radius:13px;color:#d4def0;font-size:12px;font-weight:750;min-height:48px}
.sidebar-nav a.active{background:linear-gradient(100deg,#5d61ee,#626ce8);box-shadow:0 8px 18px #4b55dd40}
.nav-ico{width:35px;height:35px;border-radius:12px;display:grid;place-items:center;text-align:center;font-size:17px;background:linear-gradient(135deg,#ffffff20,#ffffff09);border:1px solid #ffffff20;box-shadow:inset 0 1px 0 #ffffff12;transition:transform .2s,box-shadow .2s}
.sidebar-nav a:hover .nav-ico{transform:translateY(-2px);box-shadow:0 7px 14px #0e285033}
.sidebar-nav a:nth-child(1) .nav-ico{background:linear-gradient(135deg,#5e86ff,#5266dc)}
.sidebar-nav a:nth-child(2) .nav-ico{background:linear-gradient(135deg,#42dfbd,#20a9c5)}
.sidebar-nav a:nth-child(3) .nav-ico{background:linear-gradient(135deg,#ffbd72,#ff8e76)}
.sidebar-nav a:nth-child(4) .nav-ico{background:linear-gradient(135deg,#9a8bff,#7066e9)}
.sidebar-nav a:nth-child(5) .nav-ico{background:linear-gradient(135deg,#ffd56e,#ffad52)}
.sidebar-divider{margin:18px 8px;border-color:#ffffff20}
.sidebar-profile{padding:10px;background:linear-gradient(135deg,#ffffff12,#ffffff08);border-color:#ffffff20;border-radius:14px}
.profile-avatar{width:36px;height:36px;border-radius:12px;background:linear-gradient(135deg,#dce8ff,#a9c5ff);box-shadow:0 4px 12px #102e5b25}
.sidebar-logout{font-size:11px;padding:12px 10px}
.topbar{height:78px;padding:0 32px;background:#f6f7ff;border-bottom:0;justify-content:space-between}
.topbar-breadcrumb{font-size:10px;font-weight:800;letter-spacing:.4px;color:#95a0b7}
.topbar-user{gap:12px;font-size:11px}.topbar-user a{padding:8px 11px;border-radius:10px;color:#5d61ee;background:#f0f2ff}
.role-pill{background:#eef1ff;color:#5d61ee}
.dashboard-wrap{width:min(1200px,94%);margin:30px auto 48px}
.teacher-hero{border-radius:25px;padding:34px clamp(24px,4vw,48px);background:linear-gradient(112deg,#4f56df 0%,#6869f1 55%,#8782ff 100%);min-height:230px;box-shadow:0 18px 40px #6666ed28}
.teacher-hero h1{font-family:inherit;font-size:clamp(25px,3vw,38px);letter-spacing:-1.3px;line-height:1.18}
.teacher-hero p{font-size:13px;line-height:1.75;color:#e4e5ff}
.hero-kicker{color:#e8eaff;letter-spacing:.5px;background:#ffffff1b;border:1px solid #ffffff35;border-radius:99px;padding:7px 11px;display:inline-flex}
.hero-equation{border-radius:18px;background:#ffffff20;border:1px solid #ffffff4a;backdrop-filter:blur(8px);color:#fff;box-shadow:0 14px 35px #33349c28}
.stat-grid{gap:15px;margin:20px 0 30px}.stat-card{border-radius:17px;padding:17px 19px;box-shadow:0 5px 17px #29345e05}.stat-icon{width:44px;height:44px;border-radius:14px;font-size:21px}.stat-card small{font-size:10px;letter-spacing:.2px}.stat-card strong{font-size:23px}
.section-head{margin:29px 0 14px}.section-head h2{font-size:19px}.section-head p{font-size:11px}
.workspace-grid{gap:15px}.workspace-card{border-radius:19px;min-height:190px;padding:19px;background:linear-gradient(135deg,#fff,var(--icon-bg));box-shadow:0 6px 20px #29345e05}.workspace-card h3{font-size:15px}.workspace-card p{font-size:11px}.card-icon{width:43px;height:43px;border-radius:14px;font-size:21px;box-shadow:0 5px 12px #23365c0a}.card-number{font-size:9px}.card-bottom{font-size:10px}
.dashboard-footer{margin-top:24px;background:#eef1ff;border:1px solid #e3e8fa;border-radius:14px;color:#7889a5;padding:14px 17px}
@media(max-width:1050px){.teacher-sidebar{width:220px}.teacher-main{margin-left:220px}.topbar{padding:0 24px}}
@media(max-width:720px){.teacher-sidebar{width:245px}.teacher-main{margin-left:0}.topbar{height:62px;padding:0 16px}.topbar-breadcrumb{display:none}.dashboard-wrap{margin-top:20px}.teacher-hero{padding:24px;min-height:220px}.sidebar-nav a{font-size:12px}}

</style>
<link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
</head>
<body class="dashboard-body">
<aside class="teacher-sidebar" id="teacherSidebar">
<a class="sidebar-brand" href="dashboard.php"><span class="brand-mark">M</span><span><div class="brand-name">MathLearn</div><div class="brand-sub">TEACHER WORKSPACE</div></span></a>
<div class="sidebar-label">MENU UTAMA</div>
<nav class="sidebar-nav" aria-label="Navigasi Guru">
<a class="active" href="dashboard.php"><span class="nav-ico">⌂</span>Dashboard</a>
<a href="materi/index.php"><span class="nav-ico">📚</span>Materi Pembelajaran</a>
<a href="media/index.php"><span class="nav-ico">🎬</span>Media Multimedia</a>
<a href="simulasi/index.php"><span class="nav-ico">📈</span>Manajemen Simulasi</a>
<a href="kuis/index.php"><span class="nav-ico">📝</span>Evaluasi / Quiz</a>
</nav>
<div class="sidebar-divider"></div>
<div class="sidebar-profile"><span class="profile-avatar"><?= strtoupper(substr($namaGuru,0,1)) ?></span><div><div class="profile-name"><?= $namaGuru ?></div><div class="profile-role">Guru Matematika</div></div></div>
<a class="sidebar-logout" href="../logout.php">↪ Keluar</a>
</aside>
<div class="teacher-main">
<header class="topbar"><button class="mobile-menu" id="sidebarToggle" aria-label="Buka menu">☰</button><div class="topbar-breadcrumb">RUANG GURU / DASHBOARD</div><div class="topbar-user"><span><?= $namaGuru ?></span><span class="role-pill">Guru</span><a href="../logout.php">Keluar</a></div></header>
<main class="dashboard-wrap">
<section class="teacher-hero">
<div class="hero-copy">
<span class="hero-kicker">Teacher Workspace · MathLearn</span>
<h1>Selamat datang kembali,<br><?= $namaGuru ?>!</h1>
<p>Kelola materi, media pembelajaran, simulasi, dan evaluasi siswa dalam satu ruang kerja. Mari buat pembelajaran matematika lebih interaktif.</p>
</div>
<div class="hero-equation"><small>MATHEMATICS LAB</small>y = ax + b</div>
</section>
<section class="stat-grid" aria-label="Ringkasan aktivitas Guru">
<div class="stat-card"><span class="stat-icon blue">▤</span><div><small>TOTAL MATERI</small><strong><?= $totalMateri ?></strong></div></div>
<div class="stat-card"><span class="stat-icon teal">▧</span><div><small>MEDIA PEMBELAJARAN</small><strong><?= $totalMedia ?></strong></div></div>
<div class="stat-card"><span class="stat-icon purple">∑</span><div><small>SIMULASI AKTIF</small><strong><?= $totalSimulasi ?></strong></div></div>
<div class="stat-card"><span class="stat-icon orange">✓</span><div><small>QUIZ DIBUAT</small><strong><?= $totalKuis ?></strong></div></div>
</section>
<section aria-labelledby="workspace-title">
<div class="section-head"><div><h2 id="workspace-title">Ruang Kerja Guru</h2><p>Pilih menu untuk mengelola kegiatan pembelajaran.</p></div></div>
<div class="workspace-grid">
<a class="workspace-card material-card" href="materi/index.php"><div class="card-top"><span class="card-icon">📚</span><span class="card-number">01 / LEARNING</span></div><h3>Materi Pembelajaran</h3><p>Susun bab, subbab, materi teks, tujuan pembelajaran, ringkasan, dan modul pendukung.</p><div class="card-bottom"><span>Kelola materi pembelajaran</span><span class="arrow">→</span></div></a>
<a class="workspace-card media-card" href="media/index.php"><div class="card-top"><span class="card-icon">🎬</span><span class="card-number">02 / MULTIMEDIA</span></div><h3>Media Multimedia</h3><p>Lengkapi pembelajaran dengan video YouTube dan gambar ilustrasi yang menarik.</p><div class="card-bottom"><span>Kelola media pembelajaran</span><span class="arrow">→</span></div></a>
<a class="workspace-card simulation-card" href="simulasi/index.php"><div class="card-top"><span class="card-icon">📈</span><span class="card-number">03 / INTERACTIVE LAB</span></div><h3>Manajemen Simulasi</h3><p>Rancang, atur parameter, dan publikasikan simulasi matematika interaktif untuk siswa.</p><div class="card-bottom"><span>Buka ruang simulasi</span><span class="arrow">→</span></div></a>
<a class="workspace-card quiz-card" href="kuis/index.php"><div class="card-top"><span class="card-icon">📝</span><span class="card-number">04 / ASSESSMENT</span></div><h3>Evaluasi Siswa</h3><p>Buat quiz, susun soal pilihan ganda, publikasikan evaluasi, dan pantau hasil siswa.</p><div class="card-bottom"><span>Kelola evaluasi siswa</span><span class="arrow">→</span></div></a>
</div>
</section>
<div class="dashboard-footer"><span>✦</span> Materi, media, simulasi, dan quiz yang dipublikasikan dapat diakses siswa melalui ruang belajar MathLearn.</div>
</main>
</div>
<script>
const sidebar=document.getElementById('teacherSidebar');const toggle=document.getElementById('sidebarToggle');
if(toggle&&sidebar){toggle.addEventListener('click',()=>sidebar.classList.toggle('open'));document.addEventListener('click',e=>{if(window.innerWidth<=720&&sidebar.classList.contains('open')&&!sidebar.contains(e.target)&&e.target!==toggle)sidebar.classList.remove('open')});}
</script>
<script src="/mathlearn/assets/js/theme.js"></script>
</body>
</html>
