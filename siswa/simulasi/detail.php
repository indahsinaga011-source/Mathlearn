<?php
require_once __DIR__ . '/../../config/auth.php';require_once __DIR__ . '/../../config/database.php';requireRole('siswa');
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$id=(int)($_GET['id']??0);$q=$conn->prepare("SELECT sm.*,m.judul_materi,u.nama AS nama_guru FROM simulasi_matematika sm JOIN materi m ON m.id_materi=sm.id_materi JOIN guru g ON g.id_guru=sm.id_guru JOIN users u ON u.id_user=g.id_user WHERE sm.id_simulasi=? AND sm.status='publikasi' AND m.status='publikasi' LIMIT 1");$q->bind_param('i',$id);$q->execute();$sim=$q->get_result()->fetch_assoc();$q->close();if(!$sim){http_response_code(404);exit('Simulasi tidak ditemukan atau belum dipublikasikan.');}
$a=(float)$sim['koefisien_a'];$b=(float)$sim['konstanta_b'];$min=(float)$sim['nilai_min_x'];$max=(float)$sim['nilai_max_x'];$awal=(float)$sim['nilai_awal_x'];
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($sim['judul_simulasi'])?> | MathLearn</title><link rel="stylesheet" href="../../assets/css/style.css"><style>.wrap{width:min(900px,92%);margin:34px auto 60px}.muted{color:#70839a;font-size:13px;line-height:1.7}.card{background:#fff;border:1px solid #e1eaf4;border-radius:15px;padding:25px;box-shadow:0 8px 24px #183b6510;margin-top:20px}.equation{background:linear-gradient(110deg,#153e72,#1769c7,#159dbb);border-radius:12px;padding:22px;color:#fff;text-align:center;margin:18px 0}.equation small{display:block;font-size:10px;letter-spacing:1px}.equation strong{display:block;font-size:34px;margin-top:7px}.range{display:grid;grid-template-columns:1fr 75px;gap:12px;align-items:center;margin:18px 0}.range input{width:100%;accent-color:#1769e8}.value{padding:10px;background:#eaf3ff;color:#075bb4;border-radius:9px;text-align:center;font-weight:800}.results{display:grid;grid-template-columns:1fr 1fr;gap:12px}.result{padding:16px;border:1px solid #e5edf6;border-radius:11px;background:#fbfdff}.result span{display:block;color:#718198;font-size:11px;margin-bottom:6px}.result strong{font-size:24px;color:#153b69}.steps{padding:15px;border-radius:11px;background:#f3f7fc;color:#43566e;font-size:13px;line-height:1.9;margin-top:14px}.btn{display:inline-block;padding:10px 14px;border-radius:8px;background:#eaf3ff;color:#075bb4;text-decoration:none;font-size:12px;font-weight:700;border:0;cursor:pointer}.back{display:inline-block;padding:10px 13px;border-radius:8px;background:#eaf3ff;color:#075bb4;text-decoration:none;font-size:12px;font-weight:700}@media(max-width:600px){.results{grid-template-columns:1fr}.equation strong{font-size:27px}}</style><link rel="stylesheet" href="/mathlearn/assets/css/theme.css">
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
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/siswa/dashboard.php"><span class="ps-mark">∑</span> MathLearn</a><div class="ps-label">MENU BELAJAR</div><nav><a href="/mathlearn/siswa/dashboard.php" data-ps-path="/siswa/dashboard.php"><span class="ps-ico">🏠</span>Dashboard</a><a href="/mathlearn/siswa/materi/index.php" data-ps-path="/siswa/materi/index.php"><span class="ps-ico">📚</span>Materi</a><a href="/mathlearn/siswa/media/index.php" data-ps-path="/siswa/media/index.php"><span class="ps-ico">▷</span>Media Interaktif</a><a href="/mathlearn/siswa/simulasi/index.php" data-ps-path="/siswa/simulasi/index.php"><span class="ps-ico">⌁</span>Simulasi</a><a href="/mathlearn/siswa/kuis/index.php" data-ps-path="/siswa/kuis/index.php"><span class="ps-ico">✦</span>Kuis & Tantangan</a></nav><div class="ps-bottom">Matematika itu seru!<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button><header class="topbar student-consistent-topbar"><span class="student-top-crumb">RUANG BELAJAR / MATHLEARN</span><div class="top-actions student-top-actions"><div class="profile-chip student-profile-chip"><span class="avatar student-avatar"><?= e(mb_substr($_SESSION['nama'] ?? 'S',0,1,'UTF-8')) ?></span><div><strong><?= e($_SESSION['nama'] ?? 'Siswa') ?></strong><small>Siswa</small><small class="profile-nis">NIS: <?= e($_SESSION['nis'] ?? '-') ?></small></div></div></div></header><main class="wrap"><a class="back" href="index.php">← Daftar Simulasi</a><section class="card"><p class="muted">MATERI: <?=e($sim['judul_materi'])?> · GURU: <?=e($sim['nama_guru'])?></p><h1><?=e($sim['judul_simulasi'])?></h1><p class="muted"><?=e($sim['deskripsi'])?></p><?php if($sim['instruksi']):?><p><strong>Instruksi:</strong> <?=nl2br(e($sim['instruksi']))?></p><?php endif;?><div class="equation"><small>PERSAMAAN LINEAR</small><strong id="equation">y = <?=e(rtrim(rtrim(number_format($a,2,'.',''),'0'),'.'))?>x <?= $b<0?'−':'+' ?> <?=e(rtrim(rtrim(number_format(abs($b),2,'.',''),'0'),'.'))?></strong></div><label for="nilaiX"><strong>Ubah nilai x</strong></label><div class="range"><input type="range" id="nilaiX" min="<?=e($min)?>" max="<?=e($max)?>" step="0.01" value="<?=e($awal)?>"><output class="value" id="nilaiXOutput"><?=e($awal)?></output></div><p class="muted">Rentang nilai x: <?=e($min)?> sampai <?=e($max)?></p><div class="results"><div class="result"><span>Nilai variabel (x)</span><strong id="hasilX"></strong></div><div class="result"><span>Hasil perhitungan (y)</span><strong id="hasilY"></strong></div></div><div class="steps" aria-live="polite"><strong>Langkah perhitungan:</strong><br><span id="steps"></span></div><button class="btn" type="button" id="reset" style="margin-top:14px">Kembalikan nilai awal</button></section></main><script>
(function(){const a=<?=json_encode($a)?>,b=<?=json_encode($b)?>,start=<?=json_encode($awal)?>,slider=document.getElementById('nilaiX');const fmt=n=>Number(n.toFixed(2)).toString();function update(){const x=Number(slider.value),ax=a*x,y=ax+b;document.getElementById('nilaiXOutput').textContent=fmt(x);document.getElementById('hasilX').textContent=fmt(x);document.getElementById('hasilY').textContent=fmt(y);document.getElementById('steps').textContent='y = '+fmt(a)+' × '+fmt(x)+' + ('+fmt(b)+') = '+fmt(ax)+' + ('+fmt(b)+') = '+fmt(y);}slider.addEventListener('input',update);document.getElementById('reset').addEventListener('click',()=>{slider.value=start;update()});update()})();
</script><script>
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
