<?php
require_once __DIR__ . '/../../config/auth.php';require_once __DIR__ . '/../../config/database.php';requireRole('siswa');function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$idUser=(int)($_SESSION['id_user']??0);$s=$conn->prepare('SELECT id_siswa FROM siswa WHERE id_user=? LIMIT 1');$s->bind_param('i',$idUser);$s->execute();$sr=$s->get_result()->fetch_assoc();$s->close();if(!$sr){http_response_code(403);exit('Profil siswa tidak ditemukan.');}$idSiswa=(int)$sr['id_siswa'];$attemptId=(int)($_GET['attempt']??0);
$q=$conn->prepare('SELECT p.*,k.judul_kuis,k.nilai_minimum,k.id_kuis,b.judul_bab FROM percobaan_kuis p JOIN kuis k ON k.id_kuis=p.id_kuis JOIN bab b ON b.id_bab=k.id_bab WHERE p.id_percobaan=? AND p.id_siswa=?');$q->bind_param('ii',$attemptId,$idSiswa);$q->execute();$result=$q->get_result()->fetch_assoc();$q->close();if(!$result){http_response_code(404);exit('Hasil kuis tidak ditemukan.');}if($result['status']!=='selesai'){header('Location: mengerjakan.php?id='.$result['id_kuis'].'&attempt='.$attemptId);exit;}
$q=$conn->prepare('SELECT s.id_soal,s.pertanyaan,s.pembahasan,s.bobot,js.is_benar,js.nilai_diperoleh,js.id_pilihan selected_id,selected.label selected_label,selected.pilihan selected_text,correct.label correct_label,correct.pilihan correct_text FROM kuis_soal ks JOIN soal s ON s.id_soal=ks.id_soal LEFT JOIN jawaban_siswa js ON js.id_soal=s.id_soal AND js.id_percobaan=? LEFT JOIN pilihan_jawaban selected ON selected.id_pilihan=js.id_pilihan LEFT JOIN pilihan_jawaban correct ON correct.id_soal=s.id_soal AND correct.is_benar=1 WHERE ks.id_kuis=? ORDER BY ks.urutan');$q->bind_param('ii',$attemptId,$result['id_kuis']);$q->execute();$answers=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();$score=(float)$result['nilai'];$passed=$score>=(float)$result['nilai_minimum'];$percent=$score;
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hasil Kuis | MathLearn</title><link rel="stylesheet" href="../../assets/css/style.css"><style>
*{box-sizing:border-box}.page{width:min(980px,94%);margin:28px auto 55px}.hero{padding:28px;border-radius:23px;color:white;background:linear-gradient(115deg,#4f55e9,#8175ff);text-align:center;box-shadow:0 14px 35px #5c5be52b}.hero h1{font-size:25px;margin:7px 0}.hero p{color:#e8eaff;margin:0}.scorecard{background:white;border:1px solid #e5eaff;border-radius:20px;padding:24px;margin-top:18px;display:grid;grid-template-columns:190px 1fr;gap:22px;align-items:center;box-shadow:0 8px 25px #193d6508}.scorecircle{width:170px;height:170px;border-radius:50%;background:conic-gradient(#5b5eef <?=$percent?>%,#eef0ff 0);display:grid;place-items:center;margin:auto;position:relative}.scorecircle:before{content:'';position:absolute;inset:13px;background:white;border-radius:50%}.scorecircle strong{position:relative;color:#5559e8;font-size:35px}.status{display:inline-block;padding:8px 12px;border-radius:25px;font-weight:900;font-size:12px;background:<?=$passed?'#e6fbf2':'#fff2e5'?>;color:<?=$passed?'#16845c':'#b36e22'?>}.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:15px}.stat{background:#f6f7ff;border-radius:12px;padding:14px}.stat strong{display:block;color:#172d55;font-size:21px}.stat small{color:#8292b0;font-size:11px}.actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}.btn{padding:11px 15px;border-radius:10px;text-decoration:none;font-size:12px;font-weight:800;background:linear-gradient(100deg,#5a5ef1,#8175ff);color:white}.btn.light{background:#eef0ff;color:#5559dc}.review{background:white;border:1px solid #e5eaff;border-radius:18px;padding:20px;margin-top:18px}.review h2{color:#172d55;font-size:18px;margin:0 0 14px}.item{padding:16px;border:1px solid #e7eaff;border-radius:14px;margin:11px 0;background:#fbfcff}.item h3{font-size:14px;color:#172d55;margin:0 0 12px;line-height:1.6}.answer{font-size:12px;padding:10px;border-radius:9px;margin:7px 0}.answer.correct{background:#e9fbf4;color:#157c56}.answer.wrong{background:#fff0f1;color:#b4384b}.explain{padding:10px;background:#f1f6ff;color:#63799e;border-radius:9px;font-size:12px;line-height:1.6;margin-top:9px}.emptyanswer{color:#a07428;font-size:12px}.meta{color:#8090ad;font-size:12px}@media(max-width:650px){.scorecard{grid-template-columns:1fr;text-align:center}.stats{grid-template-columns:1fr 1fr}.scorecircle{width:145px;height:145px}}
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
<aside class="persistent-sidebar" id="persistentSidebar"><a class="ps-brand" href="/mathlearn/siswa/dashboard.php"><span class="ps-mark">∑</span> MathLearn</a><div class="ps-label">MENU BELAJAR</div><nav><a href="/mathlearn/siswa/dashboard.php" data-ps-path="/siswa/dashboard.php"><span class="ps-ico">🏠</span>Dashboard</a><a href="/mathlearn/siswa/materi/index.php" data-ps-path="/siswa/materi/index.php"><span class="ps-ico">📚</span>Materi</a><a href="/mathlearn/siswa/media/index.php" data-ps-path="/siswa/media/index.php"><span class="ps-ico">▷</span>Media Interaktif</a><a href="/mathlearn/siswa/simulasi/index.php" data-ps-path="/siswa/simulasi/index.php"><span class="ps-ico">⌁</span>Simulasi</a><a href="/mathlearn/siswa/kuis/index.php" data-ps-path="/siswa/kuis/index.php"><span class="ps-ico">✦</span>Kuis & Tantangan</a></nav><div class="ps-bottom">Matematika itu seru!<a href="/mathlearn/logout.php">↪ Keluar dari akun</a></div></aside><button class="ps-mobile-toggle" id="psToggle" aria-label="Buka navigasi">☰</button><header class="topbar student-consistent-topbar"><span class="student-top-crumb">RUANG BELAJAR / MATHLEARN</span><div class="top-actions student-top-actions"><div class="profile-chip student-profile-chip"><span class="avatar student-avatar"><?= e(mb_substr($_SESSION['nama'] ?? 'S',0,1,'UTF-8')) ?></span><div><strong><?= e($_SESSION['nama'] ?? 'Siswa') ?></strong><small>Siswa</small><small class="profile-nis">NIS: <?= e($_SESSION['nis'] ?? '-') ?></small></div></div></div></header><main class="page"><section class="hero"><small>CHALLENGE COMPLETED</small><h1><?=e($result['judul_kuis'])?></h1><p><?=e($result['judul_bab'])?> · Percobaan ke-<?=e($result['percobaan_ke'])?></p></section><section class="scorecard"><div class="scorecircle"><strong><?=number_format($percent,0)?>%</strong></div><div><span class="status"><?=$passed?'🎉 Lulus — Hebat!':'💪 Terus berlatih!'?></span><h2 style="color:#172d55;margin:10px 0 4px"><?=$passed?'Kamu mencapai nilai minimum!':'Nilai belum mencapai batas minimum.'?></h2><p class="meta">Nilai minimum: <?=number_format((float)$result['nilai_minimum'],0)?>%. <?= $passed?'Pertahankan pencapaianmu.':'Pelajari kembali materi dan coba lagi.'?></p><div class="stats"><div class="stat"><strong><?=e($result['jumlah_benar'])?></strong><small>Jawaban benar</small></div><div class="stat"><strong><?=e($result['jumlah_salah'])?></strong><small>Jawaban salah/kosong</small></div><div class="stat"><strong><?=e(count($answers))?></strong><small>Total soal</small></div></div><div class="actions"><a class="btn" href="mengerjakan.php?id=<?=$result['id_kuis']?>">Coba Lagi ↻</a><a class="btn light" href="index.php">Kembali ke Kuis</a><a class="btn light" href="../dashboard.php">Dashboard</a></div></div></section><section class="review"><h2>📖 Review Jawaban & Pembahasan</h2><?php foreach($answers as $i=>$a):?><article class="item"><h3>Soal <?=($i+1)?>. <?=e($a['pertanyaan'])?></h3><?php if((int)$a['is_benar']===1):?><div class="answer correct">✓ Jawabanmu benar: <?=e($a['selected_label'])?>. <?=e($a['selected_text'])?></div><?php else:?><div class="answer wrong">✗ Jawabanmu: <?=e($a['selected_label']?:'Tidak dijawab')?> <?=e($a['selected_text']?:'')?></div><div class="answer correct">Jawaban benar: <?=e($a['correct_label'])?>. <?=e($a['correct_text'])?></div><?php endif;?><?php if($a['pembahasan']):?><div class="explain"><strong>Pembahasan:</strong> <?=e($a['pembahasan'])?></div><?php endif;?></article><?php endforeach;?></section></main><script>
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
