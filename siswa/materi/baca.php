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
    exit('Profil siswa belum terdaftar.');
}
$idSiswa = (int)$siswa['id_siswa'];
$idMateri = (int)($_GET['id'] ?? 0);

$sql = "
    SELECT m.*, sb.judul_subbab, b.judul_bab, mp.nama_mapel, u.nama AS nama_guru
    FROM materi m
    INNER JOIN subbab sb ON sb.id_subbab = m.id_subbab
    INNER JOIN bab b ON b.id_bab = sb.id_bab
    INNER JOIN mata_pelajaran mp ON mp.id_mapel = b.id_mapel
    INNER JOIN guru g ON g.id_guru = m.id_guru
    INNER JOIN users u ON u.id_user = g.id_user
    WHERE m.id_materi = ? AND m.status = 'publikasi'
      AND (
          NOT EXISTS (SELECT 1 FROM materi_kelas mk0 WHERE mk0.id_materi = m.id_materi)
          OR EXISTS (
              SELECT 1 FROM materi_kelas mk
              INNER JOIN anggota_kelas ak ON ak.id_kelas = mk.id_kelas
              WHERE mk.id_materi = m.id_materi
                AND ak.id_siswa = ? AND ak.status = 'aktif'
          )
      )
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('ii', $idMateri, $idSiswa);
$stmt->execute();
$materi = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$materi) {
    http_response_code(404);
    exit('Materi tidak ditemukan, belum dipublikasikan, atau tidak tersedia untuk kelas Anda.');
}

// Catat bahwa siswa mulai membuka materi.
$stmt = $conn->prepare("
    INSERT INTO progres_belajar (id_siswa, id_materi, status, persentase, terakhir_diakses)
    VALUES (?, ?, 'proses', 10, NOW())
    ON DUPLICATE KEY UPDATE
        status = IF(status = 'selesai', 'selesai', 'proses'),
        persentase = GREATEST(persentase, 10),
        terakhir_diakses = NOW()
");
$stmt->bind_param('ii', $idSiswa, $idMateri);
$stmt->execute();
$stmt->close();

// Media yang sudah ditambahkan untuk materi ini, jika ada.
$stmt = $conn->prepare('SELECT id_media, jenis_media, judul_media, file_media, url_media, deskripsi FROM media_pembelajaran WHERE id_materi = ? ORDER BY urutan, id_media');
$stmt->bind_param('i', $idMateri);
$stmt->execute();
$mediaList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['mathlearn_csrf'])) {
    $_SESSION['mathlearn_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['mathlearn_csrf'];
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'complete') {
    $postedToken = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($csrf, $postedToken)) {
        http_response_code(400);
        $notice = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } else {
        $stmt = $conn->prepare("UPDATE progres_belajar SET status='selesai', persentase=100, terakhir_diakses=NOW() WHERE id_siswa=? AND id_materi=?");
        $stmt->bind_param('ii', $idSiswa, $idMateri);
        $stmt->execute();
        $stmt->close();
        header('Location: baca.php?id=' . $idMateri . '&selesai=1');
        exit;
    }
}
$stmt = $conn->prepare('SELECT status, persentase FROM progres_belajar WHERE id_siswa=? AND id_materi=? LIMIT 1');
$stmt->bind_param('ii', $idSiswa, $idMateri);
$stmt->execute();
$progres = $stmt->get_result()->fetch_assoc() ?: ['status'=>'proses','persentase'=>10];
$stmt->close();
$persentase = max(0, min(100, (int)$progres['persentase']));
$materiSelesai = ($progres['status'] === 'selesai' || $persentase >= 100);
if (isset($_GET['selesai'])) $notice = 'Hebat! Materi ini sudah ditandai selesai.';

?><!DOCTYPE html>
<html lang="id"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($materi['judul_materi']) ?> | MathLearn</title>
<link rel="stylesheet" href="../../assets/css/style.css">
<style>
:root{--ml-navy:#142d4f;--ml-indigo:#5b5fef;--ml-purple:#8278ff;--ml-bg:#f4f6ff;--ml-text:#203b61;--ml-muted:#8090ab;--ml-border:#e5e9f8;--ml-mint:#20c9a6}
*{box-sizing:border-box}.dashboard-body{background:var(--ml-bg);color:var(--ml-text)}
.topbar{height:70px;background:#fff;border-bottom:1px solid #e9edfa;display:flex;align-items:center;justify-content:space-between;padding:0 clamp(18px,4vw,42px);position:sticky;top:0;z-index:20}
.small-brand{font-weight:800;color:var(--ml-navy);text-decoration:none;display:flex;align-items:center;gap:10px}.brand-mark.mini{background:linear-gradient(135deg,var(--ml-indigo),#36b7df);color:#fff;border-radius:12px;width:36px;height:36px;display:grid;place-items:center;font-weight:900}
.topbar-user{display:flex;align-items:center;gap:14px;font-size:13px}.role-pill{background:#f0f1ff;color:var(--ml-indigo);padding:5px 9px;border-radius:20px;font-size:11px}.topbar-user a{color:var(--ml-indigo);text-decoration:none;font-weight:700}
.learning-shell{width:min(1240px,94%);margin:28px auto 60px}.breadcrumb{font-size:12px;color:#8998b3;display:flex;gap:8px;align-items:center;margin-bottom:18px}.breadcrumb a{color:var(--ml-indigo);text-decoration:none}
.layout{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:24px;align-items:start}.main-column{min-width:0}
.lesson-hero{position:relative;overflow:hidden;border-radius:25px;padding:clamp(24px,4vw,42px);background:linear-gradient(115deg,#5156e7,#8278ff);color:white;box-shadow:0 18px 45px #5b5fef25;min-height:230px}.lesson-hero:before,.lesson-hero:after{content:"";position:absolute;border:1px solid #ffffff20;border-radius:50%;pointer-events:none}.lesson-hero:before{width:340px;height:340px;right:-65px;top:-175px}.lesson-hero:after{width:230px;height:230px;right:-10px;top:-110px}.hero-content{position:relative;z-index:2;max-width:72%}.eyebrow{display:inline-flex;align-items:center;gap:6px;background:#ffffff22;border:1px solid #ffffff25;border-radius:30px;padding:7px 11px;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.lesson-hero h1{font-size:clamp(25px,3.2vw,38px);line-height:1.16;margin:17px 0 12px;color:white}.hero-meta{display:flex;gap:10px;flex-wrap:wrap;color:#e8eaff;font-size:12px}.math-deco{position:absolute;right:7%;top:42%;transform:rotate(-7deg);background:#ffffff1c;border:1px solid #ffffff30;border-radius:20px;padding:18px 22px;text-align:center;box-shadow:0 14px 32px #3c3eb433}.math-deco strong{font-size:clamp(24px,3vw,38px);display:block;color:#ffdc70}.math-deco small{font-size:10px;color:#e9eaff}
.content-card{background:#fff;border:1px solid var(--ml-border);border-radius:20px;padding:clamp(20px,3vw,30px);margin-top:20px;box-shadow:0 8px 24px #203b6108}.section-title{display:flex;align-items:center;gap:12px;margin:0 0 18px;color:var(--ml-navy);font-size:19px}.section-icon{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:#eeefff;color:var(--ml-indigo);font-size:18px}.meta-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.chip{padding:7px 11px;border-radius:20px;background:#f3f5ff;color:#6879a0;font-size:11px;font-weight:700}
.objective-box{background:linear-gradient(120deg,#f1f0ff,#f1fffb);border:1px solid #e8e9ff;border-radius:16px;padding:18px;color:#506686;line-height:1.7;font-size:14px}.objective-box p{margin:0;white-space:pre-wrap}
.material-content{color:#354c6d;font-size:15px;line-height:1.9;overflow-wrap:anywhere}.material-content p{margin:0 0 1em}.material-content{white-space:pre-wrap}
.summary-box{border-left:4px solid var(--ml-mint);background:#f0fffb;padding:18px;border-radius:0 14px 14px 0;color:#416a68;line-height:1.8;white-space:pre-wrap}
.media-card{border:1px solid #e6ebf7;background:#f9faff;border-radius:16px;padding:16px;margin-top:14px}.media-card h3{margin:0 0 5px;font-size:15px;color:var(--ml-navy)}.media-caption{font-size:12px;color:var(--ml-muted);margin-bottom:12px}.media-card iframe{width:100%;border:0;border-radius:12px;background:#fff}.media-link{display:inline-flex;text-decoration:none;background:#eef0ff;color:var(--ml-indigo);padding:9px 12px;border-radius:10px;font-size:12px;font-weight:800;margin:5px 5px 8px 0}.media-link.green{background:#e8fff7;color:#13866c}.media-card img{display:block;max-width:100%;max-height:650px;object-fit:contain;border-radius:12px;margin:auto}
.sidebar{position:sticky;top:90px}.progress-card{background:#fff;border:1px solid var(--ml-border);border-radius:20px;padding:22px;box-shadow:0 8px 24px #203b6108}.progress-head{display:flex;align-items:center;justify-content:space-between}.progress-head h2{font-size:16px;margin:0;color:var(--ml-navy)}.progress-percent{font-size:26px;font-weight:900;color:var(--ml-indigo)}.progress-track{height:10px;background:#eceeff;border-radius:20px;overflow:hidden;margin:14px 0 8px}.progress-track span{display:block;height:100%;background:linear-gradient(90deg,#5b5fef,#20c9a6);border-radius:20px}.progress-caption{font-size:11px;color:var(--ml-muted)}.sidebar-info{margin-top:18px;background:linear-gradient(145deg,#f0f1ff,#e8fff8);border-radius:16px;padding:16px}.sidebar-info strong{display:block;color:var(--ml-navy);margin-bottom:6px}.sidebar-info p{margin:0;color:#6e7f9d;font-size:12px;line-height:1.6}.complete-button{display:block;width:100%;border:0;border-radius:13px;padding:13px 15px;margin-top:18px;background:linear-gradient(100deg,var(--ml-indigo),#8177ff);color:#fff;font-weight:800;font-size:13px;cursor:pointer;box-shadow:0 8px 18px #5b5fef25}.complete-button.done{background:linear-gradient(100deg,#16a887,#20c9a6)}.back-button{display:block;text-align:center;text-decoration:none;border:1px solid #e4e8f7;border-radius:12px;padding:11px;margin-top:10px;color:#66799a;font-weight:700;font-size:12px;background:white}.notice{background:#e8fff7;border:1px solid #b9f2df;color:#137b62;padding:12px 15px;border-radius:12px;margin-bottom:16px;font-size:13px}.notice.warn{background:#fff7e8;border-color:#ffe2a7;color:#8d6500}
@media(max-width:900px){.layout{grid-template-columns:1fr}.sidebar{position:static}.hero-content{max-width:100%;padding-right:0}.math-deco{opacity:.22;right:4%;top:30%}.progress-card{display:grid;grid-template-columns:1fr 1fr;gap:16px}.progress-card .progress-head,.progress-track,.progress-caption,.sidebar-info,.complete-button,.back-button{grid-column:1/-1}.progress-head{margin-bottom:-4px}}
@media(max-width:600px){.topbar{height:60px;padding:0 14px}.topbar-user{gap:8px;font-size:11px}.learning-shell{width:92%;margin:20px auto 40px}.lesson-hero{border-radius:20px;padding:22px;min-height:210px}.lesson-hero h1{font-size:26px}.math-deco{display:none}.content-card{padding:18px;border-radius:16px}.section-title{font-size:17px}.progress-card{display:block}.hero-meta{font-size:11px}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;transition:none!important;animation:none!important}}
</style><link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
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
.topbar:before{content:'RUANG BELAJAR / MATHLEARN';font-size:11px;font-weight:700;letter-spacing:.2px;color:#95a0b7}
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
<header class="topbar student-consistent-topbar"><span class="student-top-crumb">RUANG BELAJAR / MATHLEARN</span><div class="top-actions student-top-actions"><div class="profile-chip student-profile-chip"><span class="avatar student-avatar"><?= e(mb_substr($_SESSION['nama'] ?? 'S',0,1,'UTF-8')) ?></span><div><strong><?= e($_SESSION['nama'] ?? 'Siswa') ?></strong><small>Siswa</small><small class="profile-nis">NIS: <?= e($_SESSION['nis'] ?? '-') ?></small></div></div></div></header>
<main class="learning-shell">
<div class="breadcrumb"><a href="../dashboard.php">Dashboard</a><span>/</span><a href="index.php">Materi</a><span>/</span><span>Ruang Belajar</span></div>
<?php if ($notice): ?><div class="notice<?= isset($_POST['action'])?' warn':'' ?>"><?= e($notice) ?></div><?php endif; ?>
<div class="layout"><div class="main-column">
<section class="lesson-hero"><div class="hero-content"><span class="eyebrow">✦ Learning session</span><h1><?= e($materi['judul_materi']) ?></h1><div class="hero-meta"><span>📚 <?= e($materi['nama_mapel']) ?></span><span>• <?= e($materi['judul_bab']) ?></span><span>• <?= e($materi['judul_subbab']) ?></span></div></div><div class="math-deco"><small>MATHEMATICS / CLASS X</small><strong>f(x) = ?</strong><small>Explore · Learn · Solve</small></div></section>
<section class="content-card"><h2 class="section-title"><span class="section-icon">🎯</span>Tujuan Pembelajaran</h2><?php if (!empty($materi['tujuan_pembelajaran'])): ?><div class="objective-box"><p><?= e($materi['tujuan_pembelajaran']) ?></p></div><?php else: ?><div class="objective-box"><p>Tujuan pembelajaran belum ditambahkan oleh Guru.</p></div><?php endif; ?><div class="meta-chips"><span class="chip">👩‍🏫 <?= e($materi['nama_guru']) ?></span><span class="chip">📖 <?= e($materi['judul_subbab']) ?></span></div></section>
<section class="content-card"><h2 class="section-title"><span class="section-icon">✦</span>Materi Pembelajaran</h2><div class="material-content"><?= e($materi['isi_materi'] ?: 'Guru belum menambahkan isi materi.') ?></div></section>
<?php if (!empty($materi['ringkasan'])): ?><section class="content-card"><h2 class="section-title"><span class="section-icon">📝</span>Ringkasan Materi</h2><div class="summary-box"><?= e($materi['ringkasan']) ?></div></section><?php endif; ?>
<?php if ($mediaList): ?><section class="content-card"><h2 class="section-title"><span class="section-icon">🎬</span>Media Pembelajaran</h2><?php foreach ($mediaList as $media): ?><div class="media-card"><h3><?= e($media['judul_media']) ?></h3><div class="media-caption"><?= e(ucfirst($media['jenis_media'])) ?><?= $media['deskripsi'] ? ' · '.e($media['deskripsi']) : '' ?></div>
<?php if ($media['jenis_media']==='dokumen' && !empty($media['file_media'])): ?><a class="media-link" href="pdf.php?id=<?= (int)$idMateri ?>&media=<?= (int)$media['id_media'] ?>" target="_blank" rel="noopener">↗ Buka PDF</a><a class="media-link green" href="pdf.php?id=<?= (int)$idMateri ?>&media=<?= (int)$media['id_media'] ?>&download=1">↓ Download PDF</a><iframe src="pdf.php?id=<?= (int)$idMateri ?>&media=<?= (int)$media['id_media'] ?>" title="<?= e($media['judul_media']) ?>" style="height:min(75vh,760px)" loading="lazy"></iframe>
<?php elseif ($media['jenis_media']==='video' && !empty($media['url_media'])): ?><?php $videoId='';$parts=parse_url($media['url_media']);$host=strtolower($parts['host']??'');if($host==='youtu.be'){$videoId=trim($parts['path']??'', '/');}elseif(in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true)){parse_str($parts['query']??'', $query);if(!empty($query['v']))$videoId=$query['v'];if(!$videoId&&preg_match('~^/(?:embed|shorts)/([A-Za-z0-9_-]{6,20})~',$parts['path']??'', $match))$videoId=$match[1];} ?><?php if(preg_match('/^[A-Za-z0-9_-]{6,20}$/',$videoId)): ?><div style="aspect-ratio:16/9;position:relative"><iframe src="https://www.youtube-nocookie.com/embed/<?= e($videoId) ?>" title="<?= e($media['judul_media']) ?>" style="position:absolute;inset:0;width:100%;height:100%" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div><?php else: ?><a class="media-link" href="<?= e($media['url_media']) ?>" target="_blank" rel="noopener noreferrer">▶ Buka video</a><?php endif; ?>
<?php elseif ($media['jenis_media']==='gambar' && !empty($media['file_media'])): ?><img src="../../<?= e(ltrim($media['file_media'],'/')) ?>" alt="<?= e($media['judul_media']) ?>"><?php elseif (!empty($media['url_media'])): ?><a class="media-link" href="<?= e($media['url_media']) ?>" target="_blank" rel="noopener noreferrer">↗ Buka media</a><?php elseif (!empty($media['file_media'])): ?><p class="media-caption">File: <?= e($media['file_media']) ?></p><?php endif; ?></div><?php endforeach; ?></section><?php endif; ?>
</div><aside class="sidebar"><div class="progress-card"><div class="progress-head"><h2>Progres Belajar</h2><span class="progress-percent"><?= $persentase ?>%</span></div><div class="progress-track"><span style="width:<?= $persentase ?>%"></span></div><div class="progress-caption"><?= $materiSelesai?'Materi sudah selesai!':'Terus belajar, kamu semakin dekat dengan target.' ?></div><div class="sidebar-info"><strong><?= $materiSelesai?'🏆 Materi selesai!':'✨ Keep learning!' ?></strong><p><?= $materiSelesai?'Kamu telah menandai materi ini selesai. Hebat!':'Baca materi dan media pembelajaran. Setelah selesai, tandai materi agar progresmu tercatat.' ?></p></div><form method="post"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="complete"><button class="complete-button<?= $materiSelesai?' done':'' ?>" type="submit"<?= $materiSelesai?' disabled':'' ?>><?= $materiSelesai?'✓ Sudah Selesai':'✓ Tandai Materi Selesai' ?></button></form><a class="back-button" href="index.php">← Kembali ke daftar materi</a></div></aside></div>
</main><script>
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
</body></html>
