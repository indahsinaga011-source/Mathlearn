<?php
require_once __DIR__ . '/../../config/auth.php';require_once __DIR__ . '/../../config/database.php';requireRole('siswa');function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$idUser=(int)($_SESSION['id_user']??0);$s=$conn->prepare('SELECT id_siswa FROM siswa WHERE id_user=? LIMIT 1');$s->bind_param('i',$idUser);$s->execute();$row=$s->get_result()->fetch_assoc();$s->close();if(!$row){http_response_code(403);exit('Profil siswa tidak ditemukan.');}$idSiswa=(int)$row['id_siswa'];
$sql="SELECT k.id_kuis,k.judul_kuis,k.deskripsi,k.durasi,k.nilai_minimum,k.tanggal_mulai,k.tanggal_selesai,b.judul_bab,COUNT(ks.id_kuis_soal) jumlah_soal,(SELECT COUNT(*) FROM percobaan_kuis p WHERE p.id_kuis=k.id_kuis AND p.id_siswa=?) jumlah_percobaan,(SELECT MAX(p.nilai) FROM percobaan_kuis p WHERE p.id_kuis=k.id_kuis AND p.id_siswa=? AND p.status='selesai') nilai_terbaik FROM kuis k JOIN bab b ON b.id_bab=k.id_bab LEFT JOIN kuis_soal ks ON ks.id_kuis=k.id_kuis WHERE k.status='aktif' AND (k.tanggal_mulai IS NULL OR k.tanggal_mulai<=NOW()) AND (k.tanggal_selesai IS NULL OR k.tanggal_selesai>=NOW()) AND (k.id_kelas IS NULL OR EXISTS(SELECT 1 FROM anggota_kelas ak WHERE ak.id_kelas=k.id_kelas AND ak.id_siswa=? AND ak.status='aktif')) GROUP BY k.id_kuis ORDER BY k.created_at DESC";
$q=$conn->prepare($sql);$q->bind_param('iii',$idSiswa,$idSiswa,$idSiswa);$q->execute();$quizzes=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();$done=count(array_filter($quizzes,fn($v)=>$v['nilai_terbaik']!==null));$total=count($quizzes);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Kuis & Tantangan | MathLearn</title><link rel="stylesheet" href="../../assets/css/style.css"><style>
*{box-sizing:border-box}.page{width:min(1120px,94%);margin:30px auto 60px}.hero{border-radius:25px;padding:30px 34px;color:white;background:linear-gradient(115deg,#4e54e9,#8476ff);position:relative;overflow:hidden;box-shadow:0 15px 35px #5c5be52b}.hero:after{content:'?  ∑  π';position:absolute;right:25px;top:20px;font-size:68px;opacity:.15;transform:rotate(-8deg)}.hero h1{font-size:30px;margin:8px 0}.hero p{color:#e8eaff;margin:0;max-width:600px;line-height:1.6}.statrow{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:18px 0}.stat{background:#fff;border:1px solid #e6eaff;border-radius:16px;padding:16px;display:flex;gap:12px;align-items:center}.stat .ico{width:42px;height:42px;border-radius:13px;background:#efedff;display:grid;place-items:center;font-size:20px}.stat strong{display:block;color:#172d55;font-size:20px}.stat small{color:#8a9ab8}.sectionhead{display:flex;justify-content:space-between;align-items:end;gap:12px;margin:24px 0 14px}.sectionhead h2{margin:0;color:#172d55;font-size:21px}.sectionhead p{margin:4px 0 0;color:#8a9ab8;font-size:12px}.grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px}.card{background:white;border:1px solid #e5eaff;border-radius:18px;overflow:hidden;box-shadow:0 8px 24px #1a3c6508;transition:.2s;display:flex;flex-direction:column}.card:hover{transform:translateY(-4px);box-shadow:0 15px 32px #4d58e51c}.visual{height:130px;padding:18px;position:relative;overflow:hidden;background:linear-gradient(135deg,#e5e5ff,#d8dcff)}.visual.green{background:linear-gradient(135deg,#d5fff2,#baf4e4)}.visual.orange{background:linear-gradient(135deg,#fff1d8,#ffe4be)}.visual.pink{background:linear-gradient(135deg,#ffe4f3,#f3d8ff)}.visual:after{content:'○';position:absolute;right:-10px;top:-55px;font-size:150px;opacity:.14}.visual .math{position:absolute;right:22px;bottom:12px;font-size:47px;font-weight:900;color:#625ff1;opacity:.78}.visual.green .math{color:#0e9f88}.visual.orange .math{color:#d48c22}.visual.pink .math{color:#ba56bc}.tag{display:inline-block;background:#ffffffc9;border-radius:20px;padding:6px 9px;font-size:10px;color:#65769a;font-weight:800}.body{padding:17px;display:flex;flex-direction:column;flex:1}.body h3{font-size:16px;color:#172d55;margin:0 0 6px}.body p{font-size:12px;color:#8191af;line-height:1.6;margin:0 0 13px;min-height:35px}.meta{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.meta span{font-size:10px;background:#f3f5ff;color:#64759a;padding:6px 8px;border-radius:20px}.status{font-size:11px;color:#15815a;background:#e9fbf4;padding:6px 9px;border-radius:20px;display:inline-block;margin-bottom:12px}.status.pending{background:#fff5e6;color:#b27820}.btn{display:block;text-align:center;text-decoration:none;border-radius:10px;padding:11px 13px;font-weight:800;font-size:12px;color:white;background:linear-gradient(100deg,#5a5ef1,#8175ff);margin-top:auto}.empty{background:white;border:1px solid #e5eaff;border-radius:18px;padding:34px;text-align:center;color:#8191af}.empty .symbol{font-size:45px}.topbar-user a{font-weight:700}@media(max-width:850px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.grid,.statrow{grid-template-columns:1fr}.hero{padding:24px}.hero h1{font-size:25px}.visual{height:115px}}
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
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/siswa/dashboard.php"><span class="ps-mark">∑</span> MathLearn</a><div class="ps-label">MENU BELAJAR</div><nav><a href="/mathlearn/siswa/dashboard.php" data-ps-path="/siswa/dashboard.php"><span class="ps-ico">🏠</span>Dashboard</a><a href="/mathlearn/siswa/materi/index.php" data-ps-path="/siswa/materi/index.php"><span class="ps-ico">📚</span>Materi</a><a href="/mathlearn/siswa/media/index.php" data-ps-path="/siswa/media/index.php"><span class="ps-ico">▷</span>Media Interaktif</a><a href="/mathlearn/siswa/simulasi/index.php" data-ps-path="/siswa/simulasi/index.php"><span class="ps-ico">⌁</span>Simulasi</a><a href="/mathlearn/siswa/kuis/index.php" data-ps-path="/siswa/kuis/index.php"><span class="ps-ico">✦</span>Kuis & Tantangan</a></nav><div class="ps-bottom">Matematika itu seru!<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button><header class="topbar student-consistent-topbar"><span class="student-top-crumb">RUANG BELAJAR / MATHLEARN</span><div class="top-actions student-top-actions"><div class="profile-chip student-profile-chip"><span class="avatar student-avatar"><?= e(mb_substr($_SESSION['nama'] ?? 'S',0,1,'UTF-8')) ?></span><div><strong><?= e($_SESSION['nama'] ?? 'Siswa') ?></strong><small>Siswa</small><small class="profile-nis">NIS: <?= e($_SESSION['nis'] ?? '-') ?></small></div></div></div></header><main class="page"><section class="hero"><small>LEARNING ARENA / EVALUASI</small><h1>Quiz & Challenge Zone ✦</h1><p>Uji pemahamanmu, kumpulkan pencapaian, dan lihat seberapa jauh kamu menguasai Matematika. Setiap tantangan adalah kesempatan untuk berkembang!</p></section><section class="statrow"><div class="stat"><span class="ico">📝</span><div><strong><?=$total?></strong><small>Kuis tersedia</small></div></div><div class="stat"><span class="ico">🏆</span><div><strong><?=$done?></strong><small>Kuis pernah diselesaikan</small></div></div><div class="stat"><span class="ico">⭐</span><div><strong><?=count(array_filter($quizzes,fn($v)=>(int)$v['jumlah_percobaan']>0))?></strong><small>Kuis yang pernah dicoba</small></div></div></section><div class="sectionhead"><div><h2>Jelajahi Tantangan</h2><p>Pilih kuis yang sudah dipublikasikan Guru untuk kelasmu.</p></div><a class="btn" style="margin:0;padding:9px 13px" href="../dashboard.php">Dashboard</a></div><?php if(!$quizzes):?><div class="empty"><div class="symbol">✨</div><strong>Belum ada kuis yang tersedia</strong><p>Kuis akan muncul di sini setelah Guru mempublikasikannya.</p><a class="btn" style="display:inline-block;margin-top:12px" href="../materi/index.php">Belajar materi dulu</a></div><?php else:?><div class="grid"><?php foreach($quizzes as $i=>$k):$palette=['','green','orange','pink'];$symbols=['✦','∑','π','√'];$best=$k['nilai_terbaik'];?><article class="card"><div class="visual <?=$palette[$i%4]?>"><span class="tag">MATEMATIKA · KUIS</span><div class="math"><?=$symbols[$i%4]?></div></div><div class="body"><h3><?=e($k['judul_kuis'])?></h3><p><?=e($k['deskripsi']?:'Uji pemahamanmu melalui soal-soal yang disiapkan guru.')?></p><div class="meta"><span>📚 <?=e($k['judul_bab'])?></span><span>❔ <?=$k['jumlah_soal']?> soal</span><span>⏱ <?=$k['durasi']?:'∞'?> <?= $k['durasi']?'menit':'tanpa timer'?></span></div><?php if($best!==null):?><span class="status">Nilai terbaik: <?=number_format((float)$best,0)?>%</span><?php else:?><span class="status pending">Belum dikerjakan</span><?php endif;?><a class="btn" href="mengerjakan.php?id=<?=$k['id_kuis']?>">Mulai Tantangan →</a></div></article><?php endforeach;?></div><?php endif;?></main><script>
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
