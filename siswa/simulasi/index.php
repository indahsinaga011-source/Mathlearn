<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';
requireRole('siswa');
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function nfmt($v): string { return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.'); }
$idUser = (int)($_SESSION['id_user'] ?? 0);
$q = $conn->prepare('SELECT id_siswa FROM siswa WHERE id_user=? LIMIT 1');
$q->bind_param('i', $idUser); $q->execute(); $siswa = $q->get_result()->fetch_assoc(); $q->close();
if (!$siswa) { http_response_code(403); exit('Profil siswa belum terdaftar.'); }
$idSiswa = (int)$siswa['id_siswa'];
$sql = "SELECT sp.*,m.judul_materi,b.judul_bab,sb.judul_subbab
        FROM simulasi_pembelajaran sp
        JOIN materi m ON m.id_materi=sp.id_materi
        JOIN subbab sb ON sb.id_subbab=m.id_subbab
        JOIN bab b ON b.id_bab=sb.id_bab
        WHERE sp.status='publikasi' AND m.status='publikasi'
        AND (NOT EXISTS (SELECT 1 FROM materi_kelas mk0 WHERE mk0.id_materi=sp.id_materi)
             OR EXISTS (SELECT 1 FROM materi_kelas mk JOIN anggota_kelas ak ON ak.id_kelas=mk.id_kelas
                        WHERE mk.id_materi=sp.id_materi AND ak.id_siswa=? AND ak.status='aktif'))
        ORDER BY b.urutan,sb.urutan,m.urutan,sp.created_at DESC";
$q = $conn->prepare($sql); $q->bind_param('i',$idSiswa); $q->execute(); $simulations=$q->get_result()->fetch_all(MYSQLI_ASSOC); $q->close();
$selected = null; $selectedId = (int)($_GET['id'] ?? 0);
if ($selectedId > 0) { foreach ($simulations as $item) if ((int)$item['id_simulasi'] === $selectedId) { $selected = $item; break; } if (!$selected) { http_response_code(404); } }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Interactive Math Lab | MathLearn</title><link rel="stylesheet" href="../../assets/css/style.css">
<style>
:root{--navy:#152c50;--ink:#1d3158;--muted:#7c8eae;--purple:#5b5fef;--violet:#8278ff;--mint:#24c9a7;--line:#e5eaff;--bg:#f5f6ff}
*{box-sizing:border-box}.dashboard-body{background:var(--bg);color:var(--ink)}.topbar{height:70px;background:#fff;border-bottom:1px solid #e9edfa;box-shadow:0 3px 16px #263d6605}.small-brand{font-size:17px;font-weight:850;color:var(--navy)}.brand-mark.mini{background:linear-gradient(135deg,#5b5fef,#32b7d9);border-radius:12px;width:34px;height:34px;box-shadow:0 6px 14px #5b5fef30}.topbar-user{gap:12px}.topbar-user a{font-weight:700;color:var(--purple)}
.lab-wrap{width:min(1180px,94%);margin:28px auto 64px}.crumb{display:flex;gap:9px;align-items:center;font-size:12px;color:#8a98b8;margin:0 0 18px}.crumb a{color:var(--purple);text-decoration:none}.lab-hero{position:relative;overflow:hidden;border-radius:27px;padding:30px 34px;background:linear-gradient(115deg,#5156e8,#6965f5 55%,#8879ff);color:white;box-shadow:0 18px 42px #5b5fef20;display:flex;justify-content:space-between;align-items:center;min-height:200px;margin-bottom:22px}.lab-hero:before,.lab-hero:after{content:"";position:absolute;border:1px solid #ffffff24;border-radius:50%;pointer-events:none}.lab-hero:before{width:360px;height:360px;right:70px;top:-185px}.lab-hero:after{width:260px;height:260px;right:120px;top:-135px}.hero-copy{position:relative;z-index:1;max-width:650px}.eyebrow{display:inline-flex;padding:7px 12px;border-radius:30px;background:#ffffff20;border:1px solid #ffffff24;font-size:10px;letter-spacing:.8px;font-weight:850;margin-bottom:14px}.lab-hero h1{font-size:clamp(26px,3.4vw,40px);line-height:1.12;margin:0 0 10px;font-weight:900;letter-spacing:-1px}.lab-hero h1 span{color:#ffe38a}.lab-hero p{margin:0;max-width:580px;color:#e7e9ff;font-size:13px;line-height:1.8}.hero-art{position:relative;z-index:1;width:220px;min-width:180px;height:135px;display:flex;align-items:center;justify-content:center}.math-chip{transform:rotate(-7deg);padding:20px 24px;border:1px solid #ffffff44;background:#ffffff20;backdrop-filter:blur(8px);border-radius:18px;box-shadow:0 14px 25px #282db540;text-align:center}.math-chip small{display:block;font-size:9px;letter-spacing:1px;color:#dfe2ff;font-weight:800}.math-chip strong{display:block;font-size:29px;color:#ffe17b;margin:7px 0}.math-chip span{font-size:9px;color:white}.float-symbol{position:absolute;font-weight:900;color:#ffffff90;font-size:23px}.float-symbol.one{right:2px;top:2px}.float-symbol.two{left:2px;bottom:4px}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:13px;margin-bottom:22px}.stat{display:flex;align-items:center;gap:13px;padding:16px 18px;background:#fff;border:1px solid var(--line);border-radius:18px;box-shadow:0 8px 24px #253d6605}.stat-icon{width:43px;height:43px;border-radius:14px;display:grid;place-items:center;font-size:20px;background:#ecebff}.stat:nth-child(2) .stat-icon{background:#dcfbf3}.stat:nth-child(3) .stat-icon{background:#fff4dc}.stat small{display:block;color:#8a9ab7;font-size:10px;margin-bottom:4px}.stat strong{font-size:22px;color:var(--navy)}.stat strong span{font-size:11px;color:#8191ae;font-weight:600;margin-left:3px}.section-heading{display:flex;align-items:end;justify-content:space-between;gap:15px;margin:24px 0 15px}.section-heading h2{margin:0;font-size:20px;color:var(--navy)}.section-heading p{margin:5px 0 0;font-size:12px;color:#8a98b7}.search{border:1px solid #e2e8fa;background:#fff;border-radius:13px;padding:11px 14px;width:min(310px,100%);font-size:12px;outline:none}.search:focus{border-color:#8987ff;box-shadow:0 0 0 3px #5b5fef12}.sim-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.sim-card{overflow:hidden;border:1px solid var(--line);border-radius:20px;background:#fff;box-shadow:0 8px 25px #253d6605;transition:transform .2s,box-shadow .2s}.sim-card:hover{transform:translateY(-4px);box-shadow:0 15px 30px #5b5fef12}.sim-cover{height:145px;padding:20px;position:relative;overflow:hidden;background:linear-gradient(135deg,#e7e6ff,#d9ddff);display:flex;align-items:end}.sim-card:nth-child(2n) .sim-cover{background:linear-gradient(135deg,#d9fbf2,#c3f3e9)}.sim-card:nth-child(3n) .sim-cover{background:linear-gradient(135deg,#fff0d8,#ffe4bc)}.sim-cover:before{content:"";position:absolute;width:170px;height:170px;border:1px solid #ffffff90;border-radius:50%;right:-30px;top:-90px}.cover-symbol{position:absolute;right:22px;bottom:14px;font-size:56px;font-weight:900;color:#6265ef}.sim-card:nth-child(2n) .cover-symbol{color:#12a38a}.sim-card:nth-child(3n) .cover-symbol{color:#d88c32}.cover-tag{position:relative;z-index:1;padding:7px 10px;background:#ffffffc9;border-radius:20px;font-size:10px;color:#637497;font-weight:800}.sim-card-body{padding:18px}.sim-card h3{margin:0 0 7px;font-size:17px;color:var(--navy)}.sim-card p{margin:0 0 10px;color:#8493b0;font-size:12px;line-height:1.7}.equation-preview{font-weight:850;color:#5b5fef;font-size:16px;background:#f5f5ff;border-radius:10px;padding:10px 12px;margin:12px 0}.card-foot{display:flex;justify-content:space-between;align-items:center;gap:10px}.btn{display:inline-flex;align-items:center;justify-content:center;padding:11px 15px;border-radius:12px;background:linear-gradient(100deg,#5b5fef,#8176ff);color:white;text-decoration:none;font-size:12px;font-weight:850;box-shadow:0 7px 16px #5b5fef20;border:0;cursor:pointer}.btn.secondary{background:#fff;color:#5b5fef;border:1px solid #e4e7ff;box-shadow:none}.empty{padding:34px;text-align:center;background:#fff;border:1px solid var(--line);border-radius:20px;color:#8090ad}.empty-icon{font-size:38px;margin-bottom:12px}.empty h3{color:var(--navy);margin:0 0 8px}.empty p{font-size:12px;line-height:1.7;margin:0}
/* Interactive workspace */.workspace{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(280px,.85fr);gap:17px;align-items:start}.panel{background:#fff;border:1px solid var(--line);border-radius:22px;padding:20px;box-shadow:0 8px 25px #253d6605}.panel-title{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:15px}.panel-title h2{margin:0;color:var(--navy);font-size:17px}.panel-title small{font-size:10px;color:#8a9ab7}.graph-wrap{background:linear-gradient(180deg,#fbfcff,#f7f8ff);border:1px solid #e9edff;border-radius:18px;padding:10px;overflow:hidden}.graph-svg{display:block;width:100%;height:auto;min-height:270px}.formula-card{padding:18px 20px;background:linear-gradient(110deg,#5358e9,#8177ff);border-radius:17px;color:#fff;margin-bottom:16px;text-align:center;box-shadow:0 10px 22px #5b5fef1b}.formula-card small{display:block;font-size:10px;letter-spacing:1px;color:#e2e3ff;font-weight:800}.formula-card strong{display:block;font-size:clamp(25px,3vw,35px);margin:7px 0;color:#ffe384}.formula-card span{font-size:11px;color:#e6e8ff}.control-box{padding:15px;border:1px solid #e9edfa;border-radius:15px;margin-bottom:13px}.control-label{display:flex;justify-content:space-between;align-items:center;color:#53688c;font-size:12px;font-weight:800;margin-bottom:12px}.slider{width:100%;accent-color:#5b5fef}.slider-value{min-width:54px;padding:8px 10px;background:#efefff;color:#5b5fef;border-radius:10px;text-align:center;font-weight:900}.control-row{display:flex;align-items:center;gap:12px}.metrics{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:13px}.metric{padding:13px;border-radius:14px;background:#f7f8ff;border:1px solid #edf0ff}.metric small{display:block;color:#8393b0;font-size:10px;margin-bottom:5px}.metric strong{font-size:23px;color:#283d65}.steps-box{padding:15px;border-radius:15px;background:#f1f8ff;color:#526987;font-size:12px;line-height:1.8;margin-top:13px}.steps-box strong{color:#27466f}.right-panel{display:grid;gap:15px}.lesson-card{background:linear-gradient(135deg,#f0f0ff,#e5fff8);border:1px solid #e5eaff;border-radius:18px;padding:18px}.lesson-card h3,.challenge h3{margin:0 0 9px;font-size:15px;color:var(--navy)}.lesson-card p{font-size:12px;color:#7084a4;line-height:1.8;margin:0}.tip-list{display:grid;gap:9px;margin-top:13px}.tip{display:flex;gap:9px;font-size:11px;color:#687d9d;line-height:1.65}.tip b{color:#5b5fef}.challenge{border:1px solid #f1e6ff;background:linear-gradient(135deg,#fff9ff,#f4f2ff);border-radius:18px;padding:18px}.challenge .challenge-label{display:inline-block;background:#fff;padding:6px 9px;border-radius:20px;color:#8b55d6;font-size:10px;font-weight:850;margin-bottom:10px}.challenge p{font-size:12px;color:#7c88a5;line-height:1.7}.challenge-question{padding:12px;background:#fff;border:1px solid #eee6ff;border-radius:12px;color:#5b5fef;font-weight:800;font-size:13px;margin:10px 0}.challenge-input{width:100%;border:1px solid #e3e7fa;border-radius:10px;padding:11px 12px;font-size:12px;outline:none}.challenge-input:focus{border-color:#8a82ff}.challenge-actions{display:flex;gap:8px;margin-top:9px}.challenge-actions .btn{flex:1}.feedback{min-height:20px;margin-top:8px;font-size:11px;font-weight:800}.feedback.ok{color:#119b7b}.feedback.no{color:#db5c77}.workspace-footer{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:17px}.back{color:#5b5fef;text-decoration:none;font-size:12px;font-weight:800}.pill{display:inline-flex;background:#eff0ff;color:#6668ef;border-radius:20px;padding:6px 9px;font-size:10px;font-weight:800}
@media(max-width:850px){.workspace{grid-template-columns:1fr}.hero-art{width:190px}.sim-grid{grid-template-columns:1fr 1fr}}
@media(max-width:620px){.lab-wrap{width:94%;margin-top:18px}.lab-hero{padding:23px;min-height:180px}.hero-art{display:none}.stats{grid-template-columns:1fr}.section-heading{align-items:start;flex-direction:column}.search{width:100%}.sim-grid{grid-template-columns:1fr}.panel{padding:14px}.graph-svg{min-height:220px}.topbar{padding:0 14px}.topbar-user{gap:7px;font-size:11px}.lab-hero h1{font-size:27px}}
@media(prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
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
</head><body class="dashboard-body">
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/siswa/dashboard.php"><span class="ps-mark">∑</span> MathLearn</a><div class="ps-label">MENU BELAJAR</div><nav><a href="/mathlearn/siswa/dashboard.php" data-ps-path="/siswa/dashboard.php"><span class="ps-ico">🏠</span>Dashboard</a><a href="/mathlearn/siswa/materi/index.php" data-ps-path="/siswa/materi/index.php"><span class="ps-ico">📚</span>Materi</a><a href="/mathlearn/siswa/media/index.php" data-ps-path="/siswa/media/index.php"><span class="ps-ico">▷</span>Media Interaktif</a><a href="/mathlearn/siswa/simulasi/index.php" data-ps-path="/siswa/simulasi/index.php"><span class="ps-ico">⌁</span>Simulasi</a><a href="/mathlearn/siswa/kuis/index.php" data-ps-path="/siswa/kuis/index.php"><span class="ps-ico">✦</span>Kuis & Tantangan</a></nav><div class="ps-bottom">Matematika itu seru!<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button>
<header class="topbar student-consistent-topbar"><span class="student-top-crumb">RUANG BELAJAR / SIMULASI</span><div class="top-actions student-top-actions"><div class="profile-chip student-profile-chip"><span class="avatar student-avatar"><?= e(mb_substr($_SESSION['nama'] ?? 'S',0,1,'UTF-8')) ?></span><div><strong><?= e($_SESSION['nama'] ?? 'Siswa') ?></strong><small>Siswa</small><small class="profile-nis">NIS: <?= e($_SESSION['nis'] ?? '-') ?></small></div></div></div></header>
<main class="lab-wrap">
<?php if($selected): ?>
<div class="crumb"><a href="../dashboard.php">Dashboard</a><span>/</span><a href="index.php">Simulasi</a><span>/</span><span>Interactive Lab</span></div>
<section class="lab-hero"><div class="hero-copy"><span class="eyebrow">✦ INTERACTIVE MATH LAB</span><h1>Eksplorasi grafik,<br><span>temukan pola matematika.</span></h1><p>Geser parameter, amati perubahan grafik, dan temukan hubungan antara nilai x dan y secara langsung.</p></div><div class="hero-art"><span class="float-symbol one">π</span><span class="float-symbol two">Σx²</span><div class="math-chip"><small>LINEAR FUNCTION</small><strong>y = ax + b</strong><span>Explore · Learn · Solve</span></div></div></section>
<div class="workspace">
<section class="panel"><div class="panel-title"><h2>📈 Grafik Interaktif</h2><small>Live graph</small></div>
<div class="formula-card"><small>PERSAMAAN SIMULASI</small><strong id="formula"></strong><span id="formulaHint">Grafik akan berubah mengikuti nilai x</span></div>
<div class="graph-wrap"><svg id="graph" class="graph-svg" viewBox="0 0 720 420" role="img" aria-label="Grafik fungsi linear interaktif"></svg></div>
<div class="control-box"><div class="control-label"><span>Geser nilai variabel x</span><output class="slider-value" id="valueX">0</output></div><input class="slider" type="range" id="sliderX" min="<?= (int)$selected['nilai_min']?>" max="<?= (int)$selected['nilai_max']?>" value="<?=max((int)$selected['nilai_min'],min((int)$selected['nilai_max'],0))?>"><div class="control-label" style="margin:8px 0 0;font-weight:600"><span>Min: <?= (int)$selected['nilai_min']?></span><span>Max: <?= (int)$selected['nilai_max']?></span></div>
<div class="metrics"><div class="metric"><small>Nilai x</small><strong id="outX">0</strong></div><div class="metric"><small>Hasil y</small><strong id="outY">0</strong></div></div>
<div class="steps-box"><strong>🧮 Langkah perhitungan</strong><br><span id="steps" aria-live="polite"></span></div></div>
<div class="workspace-footer"><a class="back" href="index.php">← Kembali ke katalog simulasi</a><button class="btn secondary" type="button" id="reset">↺ Reset nilai x</button></div>
</section>
<aside class="right-panel"><section class="panel"><div class="panel-title"><h2>🧠 Pahami Konsep</h2><span class="pill">Linear</span></div><div class="lesson-card"><h3>Bagaimana grafik berubah?</h3><p>Persamaan linear berbentuk <b>y = ax + b</b>. Koefisien <b>a</b> menentukan kemiringan garis, sedangkan <b>b</b> menentukan titik potong garis pada sumbu y.</p></div><div class="tip-list"><div class="tip"><b>↗</b><span>Jika a positif, garis naik dari kiri ke kanan.</span></div><div class="tip"><b>↘</b><span>Jika a negatif, garis turun dari kiri ke kanan.</span></div><div class="tip"><b>●</b><span>Jika x berubah, nilai y akan ikut berubah.</span></div></div></section>
<section class="challenge"><span class="challenge-label">🏆 MINI CHALLENGE</span><h3>Uji pemahamanmu!</h3><p>Tanpa menggeser slider, hitung nilai y untuk x yang diberikan.</p><div class="challenge-question" id="challengeQuestion">Siap?</div><input class="challenge-input" type="number" id="challengeAnswer" placeholder="Masukkan nilai y"><div class="challenge-actions"><button class="btn" type="button" id="checkChallenge">Periksa</button><button class="btn secondary" type="button" id="newChallenge">Soal baru</button></div><div class="feedback" id="challengeFeedback" aria-live="polite"></div></section></aside>
</div>
<script>
(function(){
 const a=<?=json_encode((float)$selected['koefisien_a'])?>, b=<?=json_encode((float)$selected['konstanta_b'])?>;
 const minX=<?=json_encode((int)$selected['nilai_min'])?>, maxX=<?=json_encode((int)$selected['nilai_max'])?>;
 const slider=document.getElementById('sliderX'), svg=document.getElementById('graph');
 const fmt=n=>Number.isInteger(n)?String(n):String(Number(n.toFixed(2)));
 const signed=v=>v<0?' − '+fmt(Math.abs(v)):' + '+fmt(v);
 document.getElementById('formula').textContent='y = '+fmt(a)+'x'+signed(b);
 const W=720,H=420,L=55,R=25,T=25,B=45,plotW=W-L-R,plotH=H-T-B;
 function niceStep(range){if(range<=0)return 1;const rough=range/7,p=Math.pow(10,Math.floor(Math.log10(rough))),n=rough/p;return (n<=1?1:n<=2?2:n<=5?5:10)*p;}
 function draw(xNow){
   const y1=a*minX+b,y2=a*maxX+b;let ymin=Math.min(y1,y2),ymax=Math.max(y1,y2);if(ymin===ymax){ymin-=2;ymax+=2;}
   const pad=(ymax-ymin)*.15;ymin-=pad;ymax+=pad;const sx=x=>L+(x-minX)/(maxX-minX||1)*plotW,sy=y=>T+(ymax-y)/(ymax-ymin)*plotH;
   const xStep=niceStep(maxX-minX),yStep=niceStep(ymax-ymin);
   let grid='';for(let x=Math.ceil(minX/xStep)*xStep;x<=maxX+1e-6;x+=xStep){const px=sx(x);grid+=`<line x1="${px}" y1="${T}" x2="${px}" y2="${T+plotH}" stroke="#e7eaff" stroke-width="1"/><text x="${px}" y="${H-17}" text-anchor="middle" font-size="12" fill="#8795b4">${fmt(x)}</text>`;}
   for(let y=Math.ceil(ymin/yStep)*yStep;y<=ymax+1e-6;y+=yStep){const py=sy(y);grid+=`<line x1="${L}" y1="${py}" x2="${L+plotW}" y2="${py}" stroke="#e7eaff" stroke-width="1"/><text x="${L-10}" y="${py+4}" text-anchor="end" font-size="12" fill="#8795b4">${fmt(y)}</text>`;}
   let xAxis=sy(0),yAxis=sx(0);if(xAxis<T)xAxis=T;if(xAxis>T+plotH)xAxis=T+plotH;if(yAxis<L)yAxis=L;if(yAxis>L+plotW)yAxis=L+plotW;
   let points=[];for(let i=0;i<=100;i++){const xv=minX+(maxX-minX)*i/100;points.push(`${sx(xv)},${sy(a*xv+b)}`)}
   const px=sx(xNow),py=sy(a*xNow+b);
   svg.innerHTML=`<defs><linearGradient id="lineGrad" x1="0" x2="1"><stop offset="0" stop-color="#5b5fef"/><stop offset="1" stop-color="#24c9a7"/></linearGradient><filter id="glow"><feGaussianBlur stdDeviation="3" result="blur"/><feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge></filter></defs>${grid}<line x1="${L}" y1="${xAxis}" x2="${L+plotW}" y2="${xAxis}" stroke="#7183a8" stroke-width="2"/><line x1="${yAxis}" y1="${T}" x2="${yAxis}" y2="${T+plotH}" stroke="#7183a8" stroke-width="2"/><text x="${L+plotW-5}" y="${xAxis-10}" text-anchor="end" font-size="13" font-weight="bold" fill="#52668b">x</text><text x="${yAxis+12}" y="${T+10}" font-size="13" font-weight="bold" fill="#52668b">y</text><polyline points="${points.join(' ')}" fill="none" stroke="url(#lineGrad)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><line x1="${px}" y1="${T}" x2="${px}" y2="${T+plotH}" stroke="#8b83ff" stroke-dasharray="5 5"/><line x1="${L}" y1="${py}" x2="${L+plotW}" y2="${py}" stroke="#8b83ff" stroke-dasharray="5 5"/><circle cx="${px}" cy="${py}" r="8" fill="#fff" stroke="#5b5fef" stroke-width="4" filter="url(#glow)"/><rect x="${Math.min(px+12,L+plotW-95)}" y="${Math.max(T+5,py-33)}" width="85" height="25" rx="8" fill="#5b5fef"/><text x="${Math.min(px+54,L+plotW-52)}" y="${Math.max(T+22,py-16)}" text-anchor="middle" font-size="11" font-weight="bold" fill="#fff">(${fmt(xNow)}, ${fmt(a*xNow+b)})</text>`;
 }
 function update(){const x=Number(slider.value),ax=a*x,y=ax+b;document.getElementById('valueX').textContent=fmt(x);document.getElementById('outX').textContent=fmt(x);document.getElementById('outY').textContent=fmt(y);document.getElementById('steps').textContent='y = '+fmt(a)+' × '+fmt(x)+(b<0?' − '+fmt(Math.abs(b)):' + '+fmt(b))+' = '+fmt(y);draw(x);}
 slider.addEventListener('input',update);document.getElementById('reset').addEventListener('click',()=>{slider.value=Math.max(minX,Math.min(maxX,0));update();});update();
 let targetX=0,targetY=0;const q=document.getElementById('challengeQuestion'),answer=document.getElementById('challengeAnswer'),feedback=document.getElementById('challengeFeedback');
 function newQuestion(){targetX=Math.floor(Math.random()*(maxX-minX+1))+minX;targetY=a*targetX+b;q.textContent='Jika x = '+targetX+', berapakah nilai y?';answer.value='';feedback.textContent='';feedback.className='feedback';}
 document.getElementById('newChallenge').addEventListener('click',newQuestion);document.getElementById('checkChallenge').addEventListener('click',()=>{if(answer.value===''){feedback.textContent='Isi jawaban terlebih dahulu.';feedback.className='feedback no';return;}const val=Number(answer.value);if(Math.abs(val-targetY)<.001){feedback.textContent='🎉 Benar! Kamu berhasil menemukan nilai y.';feedback.className='feedback ok';}else{feedback.textContent='Belum tepat. Coba hitung kembali: y = ax + b.';feedback.className='feedback no';}});newQuestion();
})();
</script>
<?php elseif($selectedId>0): ?>
<div class="empty"><div class="empty-icon">🔎</div><h3>Simulasi belum tersedia</h3><p>Simulasi tidak ditemukan atau belum dipublikasikan untuk akunmu.</p><p style="margin-top:15px"><a class="btn secondary" href="index.php">Kembali ke katalog</a></p></div>
<?php else: ?>
<div class="crumb"><a href="../dashboard.php">Dashboard</a><span>/</span><span>Interactive Math Lab</span></div><section class="lab-hero"><div class="hero-copy"><span class="eyebrow">✦ EXPLORE · LEARN · SOLVE</span><h1>Matematika jadi nyata.<br><span>Eksplorasi tanpa batas.</span></h1><p>Temukan hubungan antarvariabel melalui simulasi yang dibuat Guru. Ubah nilai, amati pola, dan belajar dengan cara mencoba.</p></div><div class="hero-art"><span class="float-symbol one">π</span><span class="float-symbol two">Σx²</span><div class="math-chip"><small>MATHEMATICS LAB</small><strong>y = ax + b</strong><span>Interactive graph</span></div></div></section>
<div class="stats"><div class="stat"><div class="stat-icon">🧪</div><div><small>Simulasi tersedia</small><strong><?=count($simulations)?><span>simulasi</span></strong></div></div><div class="stat"><div class="stat-icon">📚</div><div><small>Topik pembelajaran</small><strong><?=count(array_unique(array_column($simulations,'judul_materi')))?><span>topik</span></strong></div></div><div class="stat"><div class="stat-icon">✨</div><div><small>Mode belajar</small><strong>Interaktif<span>visual</span></strong></div></div></div>
<div class="section-heading"><div><h2>Temukan Simulasi</h2><p>Pilih eksperimen matematika dan mulai eksplorasi.</p></div><input class="search" id="simSearch" type="search" placeholder="Cari simulasi atau materi..."></div>
<?php if(!$simulations): ?><div class="empty"><div class="empty-icon">🧪</div><h3>Lab sedang menunggu eksperimen!</h3><p>Simulasi akan muncul setelah Guru membuat dan memublikasikannya pada materi yang tersedia.</p></div>
<?php else: ?><div class="sim-grid" id="simGrid"><?php foreach($simulations as $i=>$item): ?><article class="sim-card" data-search="<?=e(strtolower($item['judul_simulasi'].' '.$item['judul_materi'].' '.$item['judul_bab'].' '.$item['judul_subbab']))?>"><div class="sim-cover"><span class="cover-tag">MATEMATIKA · INTERAKTIF</span><span class="cover-symbol"><?=($i%3===0?'↗':($i%3===1?'∑':'π'))?></span></div><div class="sim-card-body"><h3><?=e($item['judul_simulasi'])?></h3><p><?=e($item['judul_materi'])?> · <?=e($item['judul_bab'])?> / <?=e($item['judul_subbab'])?></p><p><?=e($item['deskripsi'] ?: 'Eksplorasi persamaan dengan mengubah nilai variabel dan amati hasilnya.')?></p><div class="equation-preview">y = <?=e(nfmt($item['koefisien_a']))?>x <?=((float)$item['konstanta_b']<0?'−':'+')?> <?=e(nfmt(abs((float)$item['konstanta_b'])))?></div><div class="card-foot"><span class="pill">Linear equation</span><a class="btn" href="index.php?id=<?=$item['id_simulasi']?>">Masuk Lab ↗</a></div></div></article><?php endforeach; ?></div><div class="empty" id="noSearch" style="display:none;margin-top:15px"><h3>Simulasi tidak ditemukan</h3><p>Coba gunakan kata kunci lainnya.</p></div><?php endif; ?>
<?php endif; ?>
</main>
<?php if(!$selected && $selectedId===0): ?><script>const search=document.getElementById('simSearch');if(search){search.addEventListener('input',()=>{let count=0;document.querySelectorAll('.sim-card').forEach(c=>{let show=c.dataset.search.includes(search.value.toLowerCase());c.style.display=show?'':'none';if(show)count++;});let n=document.getElementById('noSearch');if(n)n.style.display=count?'none':'';});}</script><?php endif; ?>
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
</body></html>
