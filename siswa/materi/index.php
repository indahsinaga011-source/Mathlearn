<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('siswa');

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$idUser = (int)($_SESSION['id_user'] ?? 0);
$stmt = $conn->prepare('SELECT id_siswa FROM siswa WHERE id_user = ? LIMIT 1');
$stmt->bind_param('i', $idUser);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$siswa) {
    http_response_code(403);
    exit('Profil siswa belum terdaftar. Silakan hubungi administrator.');
}
$idSiswa = (int)$siswa['id_siswa'];

$sql = "
    SELECT
        m.id_materi, m.judul_materi, m.tujuan_pembelajaran, m.ringkasan,
        m.created_at, b.judul_bab, sb.judul_subbab, mp.nama_mapel,
        u.nama AS nama_guru,
        COALESCE(pb.status, 'belum') AS progres_status,
        COALESCE(pb.persentase, 0) AS persentase
    FROM materi m
    INNER JOIN subbab sb ON sb.id_subbab = m.id_subbab
    INNER JOIN bab b ON b.id_bab = sb.id_bab
    INNER JOIN mata_pelajaran mp ON mp.id_mapel = b.id_mapel
    INNER JOIN guru g ON g.id_guru = m.id_guru
    INNER JOIN users u ON u.id_user = g.id_user
    LEFT JOIN progres_belajar pb
        ON pb.id_materi = m.id_materi AND pb.id_siswa = ?
    WHERE m.status = 'publikasi'
      AND (
          NOT EXISTS (
              SELECT 1 FROM materi_kelas mk0 WHERE mk0.id_materi = m.id_materi
          )
          OR EXISTS (
              SELECT 1
              FROM materi_kelas mk
              INNER JOIN anggota_kelas ak ON ak.id_kelas = mk.id_kelas
              WHERE mk.id_materi = m.id_materi
                AND ak.id_siswa = ?
                AND ak.status = 'aktif'
          )
      )
    ORDER BY mp.nama_mapel, b.urutan, sb.urutan, m.urutan, m.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $idSiswa, $idSiswa);
$stmt->execute();
$materiList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Materi Matematika';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | MathLearn</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
    :root{--ml-ink:#172b52;--ml-muted:#8794b0;--ml-purple:#5b5fe9;--ml-violet:#8177ff;--ml-bg:#f5f6ff;--ml-border:#e8eafe}
    *{box-sizing:border-box}
    body.dashboard-body{background:var(--ml-bg);color:var(--ml-ink)}
    .topbar{height:76px;padding:0 clamp(18px,4vw,54px);background:#fff;border-bottom:1px solid #edf0ff;display:flex;align-items:center;justify-content:space-between;gap:18px;position:sticky;top:0;z-index:10}
    .small-brand{display:flex;align-items:center;gap:10px;color:#1b2d52;text-decoration:none;font-weight:800;font-size:18px}
    .brand-mark.mini{width:34px;height:34px;border-radius:11px;background:linear-gradient(135deg,#5962ee,#3abed5);color:#fff;display:grid;place-items:center;font-weight:900}
    .topbar-user{display:flex;align-items:center;gap:12px;font-size:13px;color:#536481}.role-pill{padding:6px 10px;border-radius:99px;background:#f0f1ff;color:#5b5fe9;font-weight:700}.topbar-user a{color:#5b5fe9;text-decoration:none;font-weight:700}
    .materi-shell{width:min(1240px,calc(100% - 44px));margin:26px auto 64px}
    .crumb{font-size:11px;letter-spacing:.12em;font-weight:800;color:#99a2c0;margin-bottom:16px}
    .materi-hero{position:relative;overflow:hidden;border-radius:28px;padding:clamp(26px,4vw,48px);min-height:240px;background:linear-gradient(115deg,#5358e5 0%,#6c6df2 55%,#9182ff 100%);box-shadow:0 18px 45px #605fe52c;color:white;display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:24px}
    .materi-hero:before,.materi-hero:after{content:"";position:absolute;border:1px solid #ffffff25;border-radius:50%;pointer-events:none}.materi-hero:before{width:360px;height:360px;right:0;top:-160px}.materi-hero:after{width:260px;height:260px;right:80px;top:-110px}
    .hero-copy{position:relative;z-index:2;max-width:660px}.hero-kicker{display:inline-flex;align-items:center;gap:7px;background:#ffffff20;border:1px solid #ffffff35;border-radius:30px;padding:8px 12px;font-size:11px;font-weight:800;letter-spacing:.08em}.hero-copy h1{font-size:clamp(28px,4vw,44px);line-height:1.12;margin:18px 0 10px;color:white;letter-spacing:-.035em}.hero-copy h1 span{color:#ffe28b}.hero-copy p{max-width:570px;color:#e8eaff;line-height:1.7;font-size:14px;margin:0}.hero-art{width:230px;min-width:190px;height:170px;position:relative;z-index:2;display:grid;place-items:center}.math-card{width:185px;height:120px;transform:rotate(-7deg);border:1px solid #ffffff45;background:#ffffff20;backdrop-filter:blur(7px);border-radius:20px;box-shadow:0 14px 25px #3036a52b;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px}.math-card small{font-size:9px;letter-spacing:.13em;color:#e7e6ff;font-weight:800}.math-card strong{font-size:29px;color:#ffe17c}.orbit-symbol{position:absolute;border:1px solid #ffffff35;background:#ffffff18;border-radius:14px;padding:10px 13px;color:#fff;font-weight:800;box-shadow:0 8px 18px #3436a51c}.orbit-a{top:8px;right:10px;transform:rotate(12deg)}.orbit-b{bottom:8px;left:0;transform:rotate(-12deg)}.orbit-c{top:30px;left:5px;transform:rotate(8deg)}
    .materi-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:28px}.stat-card{background:#fff;border:1px solid var(--ml-border);border-radius:18px;padding:17px 20px;display:flex;align-items:center;gap:13px;box-shadow:0 5px 18px #273b7806}.stat-icon{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;font-size:20px;flex:none}.stat-card small{display:block;color:var(--ml-muted);font-size:11px;margin-bottom:4px}.stat-card strong{font-size:22px;color:var(--ml-ink)}.stat-card strong span{font-size:12px;color:#9aa5bd;font-weight:600}
    .catalog-head{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;flex-wrap:wrap;margin:24px 0 16px}.catalog-head h2{margin:0;color:var(--ml-ink);font-size:24px;letter-spacing:-.03em}.catalog-head p{margin:6px 0 0;color:var(--ml-muted);font-size:13px}.search-box{position:relative;width:min(330px,100%)}.search-box input{width:100%;height:46px;border:1px solid #e1e6fa;background:#fff;border-radius:14px;padding:0 15px 0 42px;outline:none;font:inherit;font-size:13px;color:#263858;transition:.2s}.search-box input:focus{border-color:#8584f6;box-shadow:0 0 0 4px #6967ef14}.search-box span{position:absolute;left:15px;top:14px;color:#8e9ab5}
    .filters{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 18px}.filter-btn{border:1px solid #e3e7f8;background:#fff;color:#7885a1;border-radius:30px;padding:9px 15px;font-size:12px;font-weight:800;cursor:pointer;transition:.2s}.filter-btn:hover{transform:translateY(-1px);border-color:#a9a9fa}.filter-btn.active{background:#5b5fe9;border-color:#5b5fe9;color:#fff;box-shadow:0 6px 14px #5b5fe92b}
    .lesson-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}.lesson-card{min-width:0;background:#fff;border:1px solid #e7eafd;border-radius:22px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 8px 24px #293d7807;transition:transform .22s,box-shadow .22s,border-color .22s}.lesson-card:hover{transform:translateY(-5px);box-shadow:0 18px 34px #3847a516;border-color:#d3d7ff}.lesson-visual{height:148px;position:relative;overflow:hidden;padding:18px;display:flex;align-items:flex-end;justify-content:space-between}.lesson-visual:before{content:"";position:absolute;width:170px;height:170px;border:1px solid #ffffff6c;border-radius:50%;right:-30px;top:-80px}.lesson-visual:after{content:"";position:absolute;width:100px;height:100px;border:1px solid #ffffff5a;border-radius:50%;right:30px;top:-45px}.visual-1{background:linear-gradient(135deg,#e9e7ff,#d9e0ff)}.visual-2{background:linear-gradient(135deg,#d9fff4,#c6f4e9)}.visual-3{background:linear-gradient(135deg,#ffefd8,#ffe1bc)}.visual-4{background:linear-gradient(135deg,#ffe1eb,#ffd4e4)}.visual-5{background:linear-gradient(135deg,#dff2ff,#cce5ff)}.visual-6{background:linear-gradient(135deg,#e8e9f7,#d7d9f2)}.visual-symbol{position:relative;z-index:1;font-size:48px;font-weight:900;color:#5b5fe9;text-shadow:0 4px 0 #ffffff55}.visual-2 .visual-symbol{color:#149d84}.visual-3 .visual-symbol{color:#db8d32}.visual-4 .visual-symbol{color:#d75e93}.visual-5 .visual-symbol{color:#3d87d4}.visual-6 .visual-symbol{color:#6269b6}.visual-label{position:relative;z-index:1;background:#ffffffb8;backdrop-filter:blur(5px);border:1px solid #ffffff85;border-radius:30px;padding:7px 10px;color:#596582;font-size:10px;font-weight:800;letter-spacing:.06em}.lesson-content{padding:19px 20px 20px;display:flex;flex-direction:column;flex:1}.lesson-tag{display:inline-flex;width:max-content;max-width:100%;padding:6px 10px;border-radius:30px;background:#f0f1ff;color:#5c60df;font-size:10px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.lesson-card h3{font-size:17px;line-height:1.4;margin:11px 0 7px;color:#20345b}.lesson-meta{color:#8a96af;font-size:11px;line-height:1.5}.lesson-card p{color:#75839e;font-size:12px;line-height:1.65;margin:10px 0 14px;min-height:40px}.status-row{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:auto;font-size:11px}.status-chip{padding:6px 9px;border-radius:30px;font-weight:800}.status-belum{background:#f0f2f9;color:#8490a8}.status-sedang{background:#e8f8f2;color:#14966c}.status-selesai{background:#e8edff;color:#5b5fe9}.progress-track{height:6px;background:#edf0fb;border-radius:30px;overflow:hidden;margin:10px 0 6px}.progress-track span{display:block;height:100%;background:linear-gradient(90deg,#5b5fe9,#26c4a4);border-radius:30px}.progress-caption{display:flex;justify-content:space-between;color:#98a3ba;font-size:10px}.lesson-cta{display:flex;justify-content:space-between;align-items:center;margin-top:16px;padding:11px 13px;border-radius:12px;background:#f3f4ff;color:#5b5fe9;text-decoration:none;font-size:12px;font-weight:800;transition:.2s}.lesson-cta:hover{background:#5b5fe9;color:white;transform:translateY(-1px)}.no-result{grid-column:1/-1;text-align:center;background:#fff;border:1px dashed #d7def2;border-radius:20px;padding:40px 20px;color:#8390aa}.no-result .big{font-size:40px;margin-bottom:8px}.no-result h3{color:#24375b;margin:8px 0}.no-result p{font-size:13px}
    @media(max-width:980px){.lesson-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.hero-art{width:190px}.materi-shell{width:calc(100% - 32px)}}
    @media(max-width:650px){.topbar{height:64px;padding:0 15px}.topbar-user{gap:7px}.materi-shell{width:calc(100% - 24px);margin:20px auto 40px}.materi-hero{border-radius:22px;min-height:auto;padding:25px 22px}.hero-art{display:none}.hero-copy h1{font-size:30px}.hero-copy p{font-size:13px}.materi-stats{grid-template-columns:1fr;gap:9px}.stat-card{padding:13px 15px}.catalog-head{align-items:stretch}.catalog-head h2{font-size:21px}.search-box{width:100%}.lesson-grid{grid-template-columns:1fr;gap:14px}.lesson-visual{height:135px}.lesson-content{padding:17px}.lesson-card p{min-height:0}}
    </style>
<link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
<style>
:root{--ml-persist-sidebar:246px}
body{padding-left:var(--ml-persist-sidebar)!important;}
.persistent-sidebar{position:fixed;left:0;top:0;bottom:0;width:246px;z-index:1000;background:linear-gradient(180deg,#142849,#1b3762);color:#fff;display:flex;flex-direction:column;padding:24px 16px;box-shadow:8px 0 24px #10254418;overflow-y:auto;font-family:inherit}
.persistent-sidebar a{text-decoration:none;color:#d5e1f4}.persistent-sidebar .ps-brand{display:flex;align-items:center;gap:10px;padding:3px 7px 24px;color:#fff;font-weight:900;font-size:16px}.persistent-sidebar .ps-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#6b70ff,#25c2c8);display:grid;place-items:center;font-size:20px;font-weight:900}.persistent-sidebar .ps-label{font-size:9px;letter-spacing:1.4px;color:#8fa9cf;font-weight:900;padding:0 10px 10px}.persistent-sidebar nav{display:flex;flex-direction:column;gap:5px}.persistent-sidebar nav a{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:11px;font-size:12px;font-weight:750;transition:.2s}.persistent-sidebar nav a:hover,.persistent-sidebar nav a.active{background:linear-gradient(100deg,#5268e8,#6875f0);color:#fff}.persistent-sidebar nav .ps-ico{width:21px;text-align:center;font-size:15px}.persistent-sidebar .ps-bottom{margin-top:auto;border-top:1px solid #ffffff18;padding-top:15px;font-size:11px;color:#b8c9e2}.persistent-sidebar .ps-bottom a{display:block;margin-top:12px;padding:9px;border-radius:9px}.persistent-sidebar .ps-bottom a:hover{background:#ffffff12;color:white}.ps-mobile-toggle{display:none;position:fixed;left:10px;top:10px;z-index:1002;border:0;border-radius:10px;background:#5064e8;color:white;width:40px;height:40px;font-size:20px;box-shadow:0 4px 12px #243b7750;cursor:pointer}
@media(max-width:760px){body{padding-left:0!important}.persistent-sidebar{transform:translateX(-105%);transition:transform .22s}.persistent-sidebar.open{transform:translateX(0)}.ps-mobile-toggle{display:block}.persistent-sidebar.open:after{content:'';position:fixed;inset:0 0 0 246px;background:#101c304d;z-index:-1}}
</style>
<style>.persistent-sidebar nav a.active,.persistent-sidebar nav a[aria-current="page"]{background:linear-gradient(100deg,#5d61ee,#626ce8)!important;color:#fff!important;box-shadow:0 8px 18px #4b55dd40!important}</style>
<style id="mathlearn-unified-student-shell">
/* Unified student navigation: match the original Student Dashboard sidebar */
:root{--ml-persist-sidebar:246px}
body{padding-left:246px!important;background:var(--ml-bg,#f6f7ff)!important}
.persistent-sidebar{width:246px!important;padding:27px 18px!important;background:#142849!important;box-shadow:none!important;border-right:0!important}
.persistent-sidebar .ps-brand{gap:12px!important;padding:0 10px 30px!important;font-size:19px!important;font-weight:800!important}
.persistent-sidebar .ps-mark{width:42px!important;height:42px!important;border-radius:14px!important;background:linear-gradient(135deg,#6b70ff,#37c7c0)!important;font-size:23px!important;box-shadow:0 9px 22px #535be75c!important}
.persistent-sidebar .ps-label{font-size:10px!important;letter-spacing:1.4px!important;color:#91a5c4!important;padding:14px 12px 9px!important}
.persistent-sidebar nav{gap:6px!important}
.persistent-sidebar nav a{gap:12px!important;padding:12px 13px!important;border-radius:12px!important;color:#d4def0!important;font-size:13px!important;font-weight:700!important}
.persistent-sidebar nav a:hover,.persistent-sidebar nav a.active,.persistent-sidebar nav a[aria-current="page"]{background:linear-gradient(100deg,#5d61ee,#626ce8)!important;color:#fff!important;box-shadow:0 8px 18px #4b55dd40!important}
.persistent-sidebar nav .ps-ico{width:22px!important;font-size:17px!important}
.persistent-sidebar .ps-bottom{margin-top:auto!important;border-top:0!important;padding-top:0!important;font-size:11px!important;color:#b5c6df!important}
.persistent-sidebar .ps-bottom::before{content:'✧\A Matematika itu seru!\A Setiap konsep baru adalah langkah menuju level pemahaman yang lebih tinggi.';white-space:pre-wrap;display:block;padding:16px;border:1px solid #ffffff18;border-radius:16px;background:linear-gradient(145deg,#243e63,#1a3154);margin-bottom:15px;line-height:1.65}
.persistent-sidebar .ps-bottom a{display:block!important;padding:11px 13px!important;margin-top:0!important;border-radius:11px!important;color:#c6d4e8!important;font-size:12px!important;font-weight:700!important}
.persistent-sidebar .ps-bottom a:hover{background:#ffffff0d!important;color:#fff!important}
.ps-mobile-toggle{display:none!important}
/* Keep the page header visually in the same family as Dashboard */
.topbar{height:76px!important;padding:0 clamp(18px,4vw,54px)!important;background:var(--ml-bg,#f6f7ff)!important;border-bottom:1px solid #edf0ff!important;display:flex!important;align-items:center!important;justify-content:space-between!important;gap:18px!important;position:sticky!important;top:0!important;z-index:20!important}
.topbar .small-brand{display:none!important}
.topbar:before{content:none!important}
.topbar-user{display:flex!important;align-items:center!important;gap:12px!important;font-size:13px!important;color:#536481!important}
.topbar-user .role-pill{padding:6px 10px!important;border-radius:99px!important;background:#f0f1ff!important;color:#5b5fe9!important;font-weight:700!important}
.topbar-user a{color:#5b5fe9!important;text-decoration:none!important;font-weight:700!important}
html[data-theme="dark"] body{background:#101827!important}
html[data-theme="dark"] .topbar{background:#172338!important;border-color:#293951!important}
html[data-theme="dark"] .topbar:before{color:#9eafc7!important}
html[data-theme="dark"] .topbar-user{color:#e7edf7!important}
@media(max-width:760px){body{padding-left:0!important}.persistent-sidebar{transform:translateX(-105%)!important;transition:transform .22s!important}.persistent-sidebar.open{transform:translateX(0)!important}.ps-mobile-toggle{display:block!important}.persistent-sidebar.open:after{content:'';position:fixed;inset:0 0 0 246px;background:#101c304d;z-index:-1}.topbar{height:64px!important;padding:0 15px!important}.topbar:before{font-size:9px}.topbar-user{gap:7px!important}}
</style>

<link rel="stylesheet" href="/mathlearn/assets/css/student-shell-consistent.css">
</head>
<body class="dashboard-body">
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/siswa/dashboard.php"><span class="ps-mark">∑</span> MathLearn</a><div class="ps-label">MENU BELAJAR</div><nav><a href="/mathlearn/siswa/dashboard.php" data-ps-path="/siswa/dashboard.php"><span class="ps-ico">🏠</span>Dashboard</a><a href="/mathlearn/siswa/materi/index.php" data-ps-path="/siswa/materi/index.php"><span class="ps-ico">📚</span>Materi</a><a href="/mathlearn/siswa/media/index.php" data-ps-path="/siswa/media/index.php"><span class="ps-ico">▷</span>Media Interaktif</a><a href="/mathlearn/siswa/simulasi/index.php" data-ps-path="/siswa/simulasi/index.php"><span class="ps-ico">⌁</span>Simulasi</a><a href="/mathlearn/siswa/kuis/index.php" data-ps-path="/siswa/kuis/index.php"><span class="ps-ico">✦</span>Kuis & Tantangan</a></nav><div class="ps-bottom">Matematika itu seru!<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button>
<header class="topbar student-consistent-topbar"><span class="student-top-crumb">RUANG BELAJAR / MATERI MATEMATIKA</span><div class="top-actions student-top-actions"><div class="profile-chip student-profile-chip"><span class="avatar student-avatar"><?= e(mb_substr($_SESSION['nama'] ?? 'S',0,1,'UTF-8')) ?></span><div><strong><?= e($_SESSION['nama'] ?? 'Siswa') ?></strong><small>Siswa</small><small class="profile-nis">NIS: <?= e($_SESSION['nis'] ?? '-') ?></small></div></div></div></header>
<main class="materi-shell">
    <section class="materi-hero">
        <div class="hero-copy">
            <span class="hero-kicker">✦ LEARNING LIBRARY</span>
            <h1>Temukan konsep.<br><span>Kuasi matematika.</span></h1>
            <p>Jelajahi materi yang disiapkan guru, pelajari konsep dengan caramu, dan terus tingkatkan progres belajarmu.</p>
        </div>
        <div class="hero-art" aria-hidden="true">
            <span class="orbit-symbol orbit-a">π</span><span class="orbit-symbol orbit-b">∑ x²</span><span class="orbit-symbol orbit-c">√</span>
            <div class="math-card"><small>MATHEMATICS / CLASS X</small><strong>f(x) = ?</strong><small>Explore · Learn · Solve</small></div>
        </div>
    </section>
    <?php
        $totalMateri = count($materiList);
        $totalSelesai = 0; $totalSedang = 0;
        foreach ($materiList as $item) {
            if ((float)$item['persentase'] >= 100 || strtolower((string)$item['progres_status']) === 'selesai') $totalSelesai++;
            elseif ((float)$item['persentase'] > 0 || strtolower((string)$item['progres_status']) === 'sedang') $totalSedang++;
        }
    ?>
    <section class="materi-stats" aria-label="Ringkasan materi">
        <div class="stat-card"><div class="stat-icon" style="background:#ecebff">📚</div><div><small>Materi tersedia</small><strong><?= $totalMateri ?> <span>materi</span></strong></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#e1fbf3">🚀</div><div><small>Sedang dipelajari</small><strong><?= $totalSedang ?> <span>materi</span></strong></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#fff3db">🏆</div><div><small>Materi selesai</small><strong><?= $totalSelesai ?> <span>materi</span></strong></div></div>
    </section>
    <section class="catalog">
        <div class="catalog-head"><div><h2>Jelajahi Materi</h2><p>Pilih materi dan mulai petualangan belajarmu.</p></div><div class="search-box"><span>⌕</span><input type="search" id="materiSearch" placeholder="Cari judul, bab, atau guru..." aria-label="Cari materi"></div></div>
        <div class="filters" role="group" aria-label="Filter progres materi"><button class="filter-btn active" data-filter="all">Semua Materi</button><button class="filter-btn" data-filter="belum">Belum dimulai</button><button class="filter-btn" data-filter="sedang">Sedang dipelajari</button><button class="filter-btn" data-filter="selesai">Selesai</button></div>
        <?php if ($totalMateri > 0): ?>
        <div class="lesson-grid" id="lessonGrid">
            <?php foreach ($materiList as $i => $materi):
                $pct = max(0,min(100,(float)$materi['persentase']));
                $statusRaw = strtolower((string)$materi['progres_status']);
                $status = ($pct >= 100 || $statusRaw === 'selesai') ? 'selesai' : (($pct > 0 || $statusRaw === 'sedang') ? 'sedang' : 'belum');
                $statusText = $status === 'selesai' ? 'Selesai' : ($status === 'sedang' ? 'Sedang dipelajari' : 'Belum dimulai');
                $symbols = ['✦','∑','π','√','ƒ','∞']; $visualClass = 'visual-'.(($i%6)+1);
                $searchText = strtolower($materi['judul_materi'].' '.$materi['judul_bab'].' '.$materi['judul_subbab'].' '.$materi['nama_mapel'].' '.$materi['nama_guru']);
            ?>
            <article class="lesson-card" data-status="<?= e($status) ?>" data-search="<?= e($searchText) ?>">
                <div class="lesson-visual <?= $visualClass ?>"><span class="visual-label"><?= e($materi['nama_mapel']) ?></span><span class="visual-symbol" aria-hidden="true"><?= $symbols[$i%6] ?></span></div>
                <div class="lesson-content">
                    <span class="lesson-tag"><?= e($materi['judul_bab']) ?></span>
                    <h3><?= e($materi['judul_materi']) ?></h3>
                    <div class="lesson-meta"><?= e($materi['judul_subbab']) ?> · Guru <?= e($materi['nama_guru']) ?></div>
                    <p><?= e($materi['ringkasan'] ?: ($materi['tujuan_pembelajaran'] ?: 'Materi pembelajaran matematika.')) ?></p>
                    <div class="status-row"><span class="status-chip status-<?= e($status) ?>"><?= e($statusText) ?></span><strong style="color:#73819d;font-size:11px"><?= number_format($pct,0) ?>%</strong></div>
                    <div class="progress-track"><span style="width:<?= $pct ?>%"></span></div><div class="progress-caption"><span>Progres belajar</span><span><?= number_format($pct,0) ?>%</span></div>
                    <a class="lesson-cta" href="baca.php?id=<?= (int)$materi['id_materi'] ?>"><span><?= $status === 'sedang' ? 'Lanjutkan belajar' : ($status === 'selesai' ? 'Ulangi materi' : 'Mulai belajar') ?></span><span>→</span></a>
                </div>
            </article>
            <?php endforeach; ?>
            <div class="no-result" id="noResult" style="display:none"><div class="big">🔎</div><h3>Materi tidak ditemukan</h3><p>Coba kata kunci lain atau ubah filter yang kamu pilih.</p></div>
        </div>
        <?php else: ?>
        <div class="no-result"><div class="big">📘</div><h3>Materi sedang disiapkan</h3><p>Materi akan muncul di sini setelah Guru memublikasikannya. Yuk, cek kembali nanti!</p><a class="lesson-cta" style="display:inline-flex" href="../dashboard.php">Kembali ke dashboard →</a></div>
        <?php endif; ?>
    </section>
</main>
<script>
(function(){
 const search=document.getElementById('materiSearch'), cards=[...document.querySelectorAll('.lesson-card')], buttons=[...document.querySelectorAll('.filter-btn')], empty=document.getElementById('noResult');
 let filter='all';
 function apply(){let visible=0;const q=(search?.value||'').toLowerCase().trim();cards.forEach(card=>{const matchFilter=filter==='all'||card.dataset.status===filter;const matchSearch=(card.dataset.search||'').includes(q);const show=matchFilter&&matchSearch;card.style.display=show?'':'none';if(show)visible++;});if(empty)empty.style.display=visible?'none':'';}
 buttons.forEach(btn=>btn.addEventListener('click',()=>{filter=btn.dataset.filter;buttons.forEach(b=>b.classList.toggle('active',b===btn));apply();}));search?.addEventListener('input',apply);
})();
</script>
<script>
(function(){
 const current=window.location.pathname;
 const nav=document.querySelector('#persistentSidebar nav');
 if(!nav)return;
 nav.querySelectorAll('a[data-ps-path]').forEach(a=>{
   const target=a.getAttribute('data-ps-path');
   let active=false;
   if(target==='/siswa/dashboard.php') active=current.endsWith('/siswa/dashboard.php');
   else active=current.startsWith(target.replace(/index\.php$/,'').replace(/\/$/,'') ) || current===target;
   if(active){a.classList.add('active');a.setAttribute('aria-current','page');}
   else {a.classList.remove('active');a.removeAttribute('aria-current');}
 });
})();
</script><script src="/mathlearn/assets/js/theme.js"></script>
<script>(function(){const s=document.getElementById('persistentSidebar'),b=document.getElementById('psToggle');if(!s||!b)return;const path=location.pathname; s.querySelectorAll('nav a').forEach(a=>{if(path===a.getAttribute('data-ps-path'))a.classList.add('active')});b.addEventListener('click',()=>s.classList.toggle('open'));document.addEventListener('click',e=>{if(innerWidth<=760&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b)s.classList.remove('open')});})();</script>
<script id="mathlearn-sidebar-active-fix">
(function(){
 const sidebar=document.getElementById('persistentSidebar');
 if(!sidebar)return;
 const path=(location.pathname.replace(/^\/mathlearn(?=\/|$)/,'')||'/').replace(/\\/g,'/');
 const links=sidebar.querySelectorAll('nav a[data-ps-path]');
 links.forEach(link=>{
   const target=(link.getAttribute('data-ps-path')||'').replace(/\\/g,'/');
   let active=false;
   if(target.endsWith('/dashboard.php')) active=(path===target);
   else {
     const base=target.replace(/index\.php$/,'').replace(/\/$/,'');
     active=(path===target || path===base || path.startsWith(base+'/'));
   }
   link.classList.toggle('active',active);
   if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');
 });
})();
</script>
<style id="mathlearn-sidebar-active-style">
.persistent-sidebar nav a.active,.persistent-sidebar nav a[aria-current="page"]{background:linear-gradient(100deg,#5d61ee,#626ce8)!important;color:#fff!important;box-shadow:0 8px 18px #4b55dd40!important;border-radius:12px!important}
.persistent-sidebar nav a:not(.active):hover{background:#ffffff12!important;color:#fff!important}
</style>
</body>
</html>
