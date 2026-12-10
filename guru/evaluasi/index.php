<?php
require_once __DIR__ . '/../../config/auth.php';
requireRole('guru');
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Evaluasi Siswa | MathLearn</title><link rel="stylesheet" href="../../assets/css/style.css"><style>.wrap{width:min(850px,92%);margin:45px auto}.panel{background:#fff;border:1px solid #e1eaf4;border-radius:16px;padding:30px;box-shadow:0 8px 24px #183b6510}.panel h1{color:#153b69}.muted{color:#70839a;line-height:1.8}.tag{display:inline-block;background:#fff4df;color:#986313;padding:7px 11px;border-radius:20px;font-size:11px;font-weight:700}.btn{display:inline-block;margin-top:16px;padding:10px 14px;border-radius:8px;background:#eaf3ff;color:#075bb4;text-decoration:none;font-weight:700;font-size:12px}</style><link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
<style>
:root{--ml-persist-sidebar:246px}
body{padding-left:var(--ml-persist-sidebar)!important;}
.persistent-sidebar{position:fixed;left:0;top:0;bottom:0;width:246px;z-index:1000;background:linear-gradient(180deg,#142849,#1b3762);color:#fff;display:flex;flex-direction:column;padding:24px 16px;box-shadow:8px 0 24px #10254418;overflow-y:auto;font-family:inherit}
.persistent-sidebar a{text-decoration:none;color:#d5e1f4}.persistent-sidebar .ps-brand{display:flex;align-items:center;gap:10px;padding:3px 7px 24px;color:#fff;font-weight:900;font-size:16px}.persistent-sidebar .ps-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#6b70ff,#25c2c8);display:grid;place-items:center;font-size:20px;font-weight:900}.persistent-sidebar .ps-label{font-size:9px;letter-spacing:1.4px;color:#8fa9cf;font-weight:900;padding:0 10px 10px}.persistent-sidebar nav{display:flex;flex-direction:column;gap:5px}.persistent-sidebar nav a{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:11px;font-size:12px;font-weight:750;transition:.2s}.persistent-sidebar nav a:hover,.persistent-sidebar nav a.active{background:linear-gradient(100deg,#5268e8,#6875f0);color:#fff}.persistent-sidebar nav .ps-ico{width:21px;text-align:center;font-size:15px}.persistent-sidebar .ps-bottom{margin-top:auto;border-top:1px solid #ffffff18;padding-top:15px;font-size:11px;color:#b8c9e2}.persistent-sidebar .ps-bottom a{display:block;margin-top:12px;padding:9px;border-radius:9px}.persistent-sidebar .ps-bottom a:hover{background:#ffffff12;color:white}.ps-mobile-toggle{display:none;position:fixed;left:10px;top:10px;z-index:1002;border:0;border-radius:10px;background:#5064e8;color:white;width:40px;height:40px;font-size:20px;box-shadow:0 4px 12px #243b7750;cursor:pointer}
@media(max-width:760px){body{padding-left:0!important}.persistent-sidebar{transform:translateX(-105%);transition:transform .22s}.persistent-sidebar.open{transform:translateX(0)}.ps-mobile-toggle{display:block}.persistent-sidebar.open:after{content:'';position:fixed;inset:0 0 0 246px;background:#101c304d;z-index:-1}}
</style>
</head><body class="dashboard-body">
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/guru/dashboard.php"><span class="ps-mark">M</span> MathLearn</a><div class="ps-label">MENU GURU</div><nav><a href="/mathlearn/guru/dashboard.php" data-ps-path="/guru/dashboard.php"><span class="ps-ico">⌂</span>Dashboard</a><a href="/mathlearn/guru/materi/index.php" data-ps-path="/guru/materi/index.php"><span class="ps-ico">▤</span>Materi Pembelajaran</a><a href="/mathlearn/guru/media/index.php" data-ps-path="/guru/media/index.php"><span class="ps-ico">▣</span>Media Multimedia</a><a href="/mathlearn/guru/simulasi/index.php" data-ps-path="/guru/simulasi/index.php"><span class="ps-ico">∑</span>Manajemen Simulasi</a><a href="/mathlearn/guru/kuis/index.php" data-ps-path="/guru/kuis/index.php"><span class="ps-ico">✎</span>Evaluasi / Quiz</a><a href="/mathlearn/guru/siswa/index.php" data-ps-path="/guru/siswa/index.php"><span class="ps-ico">♙</span>Data & Progres Siswa</a></nav><div class="ps-bottom">Ruang Kerja Guru<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button><header class="topbar"><a class="small-brand" href="../dashboard.php"><span class="brand-mark mini">M</span> MathLearn</a><div class="topbar-user"><span><?=e($_SESSION['nama']??'Guru')?></span><span class="role-pill">Guru</span><a href="../../logout.php">Keluar</a></div></header><main class="wrap"><section class="panel"><span class="tag">Tahap pengembangan berikutnya</span><h1>Evaluasi Siswa</h1><p class="muted">Halaman ini disiapkan untuk pengelolaan latihan dan kuis Matematika. Pembuatan soal, pilihan jawaban, penilaian otomatis, dan rekap hasil siswa belum diaktifkan pada tahap ini.</p><a class="btn" href="../dashboard.php">← Kembali ke Dashboard</a></section></main><script src="/mathlearn/assets/js/theme.js"></script>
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
