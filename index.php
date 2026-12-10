<?php
session_start();
// Pengguna yang sudah login tetap diarahkan ke dashboard sesuai role.
if (!empty($_SESSION['id_user'])) {
    switch ($_SESSION['role'] ?? '') {
        case 'admin': header('Location: admin/dashboard.php'); break;
        case 'guru': header('Location: guru/dashboard.php'); break;
        case 'siswa': header('Location: siswa/dashboard.php'); break;
        default: $_SESSION = []; session_destroy(); header('Location: login.php'); break;
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#102d52">
<meta name="description" content="MathLearn adalah media pembelajaran Matematika interaktif berbasis web untuk siswa kelas X SMA Swasta Katolik Cinta Kasih.">
<title>MathLearn — Media Pembelajaran Matematika Interaktif</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap');
:root{--navy:#102d52;--navy2:#173f70;--blue:#2378ed;--cyan:#24b8d0;--ink:#173454;--muted:#7186a2;--line:#e5edf7;--surface:#fff;--bg:#f6f9fe;--shadow:0 18px 50px rgba(24,65,112,.09)}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:95px}body{margin:0;color:var(--ink);background:var(--bg);font-family:'DM Sans',sans-serif;overflow-x:hidden}a{color:inherit;text-decoration:none}button,a{-webkit-tap-highlight-color:transparent}.wrap{width:min(1160px,calc(100% - 48px));margin-inline:auto}
/* HEADER */
.site-header{position:sticky;top:0;z-index:20;background:rgba(255,255,255,.91);backdrop-filter:blur(18px);border-bottom:1px solid rgba(224,234,246,.85)}.nav{height:82px;display:flex;align-items:center;justify-content:space-between;gap:25px}.brand{display:flex;align-items:center;gap:12px;flex-shrink:0;font-family:'Plus Jakarta Sans',sans-serif;font-size:20px;font-weight:800;letter-spacing:-.7px}.brand-mark{width:45px;height:45px;display:grid;place-items:center;border-radius:15px;color:#fff;font-size:23px;background:linear-gradient(145deg,#2388f4,#18b7ca);box-shadow:0 8px 20px rgba(35,136,244,.25)}.brand small{display:block;margin-top:2px;color:#8295ad;font:600 9px 'DM Sans',sans-serif;letter-spacing:1.1px;text-transform:uppercase}.navlinks{display:flex;align-items:center;gap:31px;color:#607792;font-size:13px;font-weight:700}.navlinks a:not(.nav-cta){transition:color .2s}.navlinks a:not(.nav-cta):hover{color:var(--blue)}.nav-cta{display:inline-flex;align-items:center;gap:10px;padding:12px 21px;border-radius:12px;color:#fff;background:linear-gradient(110deg,#2476ed,#159ed0);box-shadow:0 8px 18px rgba(35,120,237,.2);transition:transform .2s,box-shadow .2s}.nav-cta:hover{transform:translateY(-2px);box-shadow:0 12px 24px rgba(35,120,237,.28)}
/* HERO */
.hero-section{position:relative;isolation:isolate;padding:66px 0 78px;overflow:hidden}.hero-section:before{content:'';position:absolute;z-index:-1;width:650px;height:650px;left:-360px;top:-260px;border-radius:50%;background:radial-gradient(circle,rgba(205,232,255,.8),rgba(246,249,254,0) 70%)}.hero-section:after{content:'';position:absolute;z-index:-1;width:530px;height:530px;right:-270px;bottom:-300px;border-radius:50%;background:radial-gradient(circle,rgba(194,244,247,.65),rgba(246,249,254,0) 70%)}.hero{display:grid;grid-template-columns:1.02fr .98fr;align-items:center;gap:42px;min-height:470px}.eyebrow{display:inline-flex;align-items:center;gap:9px;padding:9px 13px;border:1px solid #d8e9fb;border-radius:30px;background:#edf6ff;color:#2878d8;font-size:10px;font-weight:800;letter-spacing:1.15px}.eyebrow-dot{width:7px;height:7px;border-radius:50%;background:#23c3a8;box-shadow:0 0 0 4px rgba(35,195,168,.12)}.hero h1{max-width:620px;margin:22px 0 17px;color:#132f53;font:800 clamp(42px,5vw,64px)/1.11 'Plus Jakarta Sans',sans-serif;letter-spacing:-3.2px}.hero h1 span{background:linear-gradient(100deg,#2478ed 12%,#18b8c9 90%);-webkit-background-clip:text;background-clip:text;color:transparent}.hero-copy>p{max-width:550px;margin:0;color:#7186a2;font-size:15px;line-height:1.9}.hero-actions{display:flex;flex-wrap:wrap;gap:13px;margin-top:29px}.btn{display:inline-flex;align-items:center;justify-content:center;gap:11px;min-height:49px;padding:0 21px;border-radius:13px;font-size:13px;font-weight:800;transition:transform .2s,box-shadow .2s,border-color .2s}.btn-primary{color:#fff;background:linear-gradient(110deg,#2475ee,#159bd2);box-shadow:0 11px 24px rgba(35,120,237,.23)}.btn-primary:hover{transform:translateY(-3px);box-shadow:0 15px 28px rgba(35,120,237,.3)}.btn-outline{border:1px solid #dce7f4;background:#fff;color:#315477}.btn-outline:hover{transform:translateY(-2px);border-color:#a9c9eb}.hero-note{display:flex;align-items:center;gap:12px;margin-top:27px;color:#8295ad;font-size:11px}.note-symbols{display:flex}.note-symbols span{display:grid;place-items:center;width:29px;height:29px;margin-left:-5px;border:2px solid var(--bg);border-radius:50%;background:#dff3ff;color:#2478cf;font-weight:800}.note-symbols span:first-child{margin-left:0;background:#dff8f2;color:#159d8d}.note-symbols span:last-child{background:#f0eaff;color:#8260ce}
/* HERO VISUAL */
.hero-art{position:relative;min-height:450px;display:grid;place-items:center}.art-halo{position:absolute;width:min(420px,90%);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,#c9efff 0%,#e1f5ff 43%,rgba(231,245,255,0) 70%)}.learning-board{position:relative;width:min(440px,100%);padding:25px;border:1px solid rgba(255,255,255,.2);border-radius:27px;color:#fff;background:linear-gradient(145deg,#123762 0%,#155b91 58%,#1595ad 100%);box-shadow:0 28px 65px rgba(19,70,119,.24);overflow:hidden;transform:rotate(1deg)}.learning-board:before,.learning-board:after{content:'';position:absolute;border:1px solid rgba(255,255,255,.12);border-radius:50%;pointer-events:none}.learning-board:before{width:300px;height:300px;right:-135px;top:-155px}.learning-board:after{width:190px;height:190px;left:-120px;bottom:-120px}.board-head,.board-foot{position:relative;z-index:1;display:flex;justify-content:space-between;align-items:center;gap:10px;color:#c3e5f5;font-size:9px;font-weight:800;letter-spacing:1.2px}.board-tag{padding:7px 10px;border:1px solid rgba(255,255,255,.22);border-radius:30px}.board-title{position:relative;z-index:1;margin:38px 0 5px;font:700 27px 'Plus Jakarta Sans',sans-serif;letter-spacing:-1px}.board-title span{color:#65dce8}.board-subtitle{position:relative;z-index:1;color:#c3e3f2;font-size:11px}.graph-panel{position:relative;z-index:1;height:155px;margin-top:24px;border:1px solid rgba(255,255,255,.15);border-radius:17px;background:rgba(255,255,255,.07);overflow:hidden}.graph-panel svg{width:100%;height:100%;display:block}.board-foot{margin-top:16px;font-size:8px}.float-math{position:absolute;z-index:2;display:grid;place-items:center;width:58px;height:58px;border:1px solid rgba(255,255,255,.55);border-radius:17px;background:rgba(255,255,255,.7);backdrop-filter:blur(12px);color:#2074b9;font:700 23px 'Plus Jakarta Sans',sans-serif;box-shadow:0 12px 28px rgba(29,92,142,.12)}.float-one{top:43px;right:2px;transform:rotate(10deg)}.float-two{bottom:36px;left:2px;transform:rotate(-9deg)}.float-three{right:0;bottom:28px;transform:rotate(8deg);width:48px;height:48px;font-size:17px}.art-caption{position:absolute;right:7px;bottom:0;color:#91a7bf;font-size:9px;font-weight:800;letter-spacing:1.6px}
/* SECTION SHARED */
.section{padding:76px 0}.section-heading{max-width:680px;margin:0 auto 38px;text-align:center}.section-kicker{color:#2879db;font-size:10px;font-weight:800;letter-spacing:1.5px}.section-heading h2{margin:12px 0 11px;color:#163455;font:800 clamp(27px,3vw,36px)/1.2 'Plus Jakarta Sans',sans-serif;letter-spacing:-1.4px}.section-heading p{margin:0;color:#7b8fa8;font-size:13px;line-height:1.8}
/* FEATURES */
.features-section{background:#fff;border-top:1px solid #edf2f8;border-bottom:1px solid #edf2f8}.feature-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:17px}.feature-card{position:relative;padding:24px 21px 23px;border:1px solid #e7eef7;border-radius:19px;background:#fff;box-shadow:0 8px 24px rgba(26,66,111,.035);transition:transform .25s,box-shadow .25s,border-color .25s}.feature-card:hover{transform:translateY(-6px);border-color:#cfe2f8;box-shadow:0 17px 32px rgba(26,66,111,.09)}.feature-icon{display:grid;place-items:center;width:49px;height:49px;margin-bottom:18px;border-radius:15px;background:#eaf3ff;color:#2778df}.feature-card:nth-child(2) .feature-icon{background:#e5faf6;color:#12a18e}.feature-card:nth-child(3) .feature-icon{background:#fff3e6;color:#e39a36}.feature-card:nth-child(4) .feature-icon{background:#f1edff;color:#8664d5}.feature-icon svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.feature-card h3{margin:0 0 8px;color:#1b3a5d;font:700 14px 'Plus Jakarta Sans',sans-serif}.feature-card p{margin:0;color:#8193aa;font-size:11.5px;line-height:1.75}
/* LEARNING */
.learning-section{background:linear-gradient(180deg,#f0f7ff 0%,#f7faff 100%)}.learning-layout{display:grid;grid-template-columns:.92fr 1.08fr;align-items:center;gap:55px}.learning-copy h2{margin:14px 0 14px;color:#163455;font:800 34px/1.22 'Plus Jakarta Sans',sans-serif;letter-spacing:-1.5px}.learning-copy p{margin:0;color:#7489a4;font-size:13px;line-height:1.9}.learning-copy .btn{margin-top:23px}.topic-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px}.topic-card{display:flex;align-items:center;gap:13px;min-height:78px;padding:15px;border:1px solid #e2ebf6;border-radius:16px;background:#fff;box-shadow:0 7px 19px rgba(26,66,111,.035)}.topic-icon{display:grid;place-items:center;flex:0 0 42px;height:42px;border-radius:13px;background:#edf5ff;color:#2679df;font:800 17px 'Plus Jakarta Sans',sans-serif}.topic-card:nth-child(2) .topic-icon{background:#e8faf7;color:#139e8d}.topic-card:nth-child(3) .topic-icon{background:#fff3e7;color:#d99035}.topic-card:nth-child(4) .topic-icon{background:#f2edff;color:#8561d0}.topic-card strong{display:block;color:#294968;font-size:12px}.topic-card small{display:block;margin-top:5px;color:#91a1b5;font-size:10px}
/* CTA + FOOTER */
.cta-section{padding:66px 0}.cta-panel{position:relative;display:flex;align-items:center;justify-content:space-between;gap:25px;padding:42px 47px;border-radius:25px;overflow:hidden;color:#fff;background:linear-gradient(110deg,#12365f 0%,#176ca0 72%,#1a9bb2 100%);box-shadow:0 20px 45px rgba(22,79,130,.16)}.cta-panel:after{content:'π   ∑   √   x²';position:absolute;right:16%;bottom:-35px;color:rgba(255,255,255,.07);font:800 75px 'Plus Jakarta Sans',sans-serif;letter-spacing:8px;transform:rotate(-8deg);pointer-events:none}.cta-copy{position:relative;z-index:1}.cta-panel h2{margin:0 0 9px;font:800 27px 'Plus Jakarta Sans',sans-serif;letter-spacing:-.9px}.cta-panel p{margin:0;color:#c5e3f2;font-size:12px;line-height:1.7}.cta-panel .btn{position:relative;z-index:1;flex-shrink:0;background:#fff;color:#1767a5;box-shadow:0 8px 20px rgba(5,35,68,.14)}.site-footer{padding:28px 0 32px;border-top:1px solid #e6edf6;background:#fff}.footer-main{display:flex;align-items:center;justify-content:space-between;gap:20px}.footer-brand{display:flex;align-items:center;gap:10px;color:#315477;font-weight:800;font-size:12px}.footer-mini-logo{display:grid;place-items:center;width:31px;height:31px;border-radius:10px;color:#fff;background:linear-gradient(145deg,#2388f4,#18b7ca);font-weight:800}.footer-copy{text-align:right;color:#8799af;font-size:10px;line-height:1.8}.footer-bottom{display:flex;justify-content:space-between;gap:15px;margin-top:20px;padding-top:15px;border-top:1px solid #edf1f7;color:#9aabc0;font-size:9px}
@media(max-width:960px){.hero{gap:20px}.hero h1{font-size:54px}.feature-grid{grid-template-columns:repeat(2,1fr)}.learning-layout{gap:30px}.navlinks{gap:19px}}
@media(max-width:700px){.wrap{width:calc(100% - 34px)}.nav{height:72px}.brand{font-size:18px}.brand-mark{width:40px;height:40px;border-radius:13px}.navlinks{gap:10px}.navlinks a:not(.nav-cta){display:none}.nav-cta{padding:11px 16px;font-size:12px}.hero-section{padding:42px 0 52px}.hero{grid-template-columns:1fr;gap:10px}.hero h1{max-width:570px;font-size:clamp(40px,10vw,54px);letter-spacing:-2.5px}.hero-copy>p{font-size:13px}.hero-art{min-height:380px;margin-top:5px}.learning-board{width:min(430px,94%)}.art-caption{right:12px}.section{padding:58px 0}.section-heading{margin-bottom:27px}.section-heading h2{font-size:29px}.learning-layout{grid-template-columns:1fr;gap:27px}.learning-copy h2{font-size:30px}.cta-section{padding:48px 0}.cta-panel{display:block;padding:31px 25px}.cta-panel h2{font-size:24px}.cta-panel .btn{margin-top:20px}.footer-main{align-items:flex-start;flex-direction:column}.footer-copy{text-align:left}.footer-bottom{flex-direction:column;gap:6px}}
@media(max-width:420px){.hero-actions{gap:9px}.btn{min-height:46px;padding:0 15px;font-size:12px}.hero-note{align-items:flex-start}.feature-grid{gap:10px}.feature-card{padding:17px 14px}.feature-card h3{font-size:12px}.feature-card p{font-size:10.5px}.topic-grid{grid-template-columns:1fr}.hero-art{min-height:335px}.learning-board{padding:20px}.board-title{font-size:23px;margin-top:30px}.graph-panel{height:125px}.float-math{width:48px;height:48px;font-size:19px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}*,*:before,*:after{transition:none!important}}
</style>
</head>
<body>
<header class="site-header">
  <div class="wrap nav">
    <a class="brand" href="index.php" aria-label="MathLearn, halaman beranda"><span class="brand-mark">M</span><span>MathLearn<small>Interactive Mathematics Learning</small></span></a>
    <nav class="navlinks" aria-label="Navigasi utama">
      <a href="#beranda">Beranda</a><a href="#fitur">Fitur</a><a href="#materi">Pembelajaran</a><a href="#tentang">Tentang</a>
      <a class="nav-cta" href="login.php">Masuk <span aria-hidden="true">→</span></a>
    </nav>
  </div>
</header>
<main>
  <section class="hero-section" id="beranda">
    <div class="wrap hero">
      <div class="hero-copy">
        <div class="eyebrow"><span class="eyebrow-dot"></span> MEDIA PEMBELAJARAN MATEMATIKA KELAS X</div>
        <h1>Belajar Matematika jadi lebih <span>mudah & bermakna.</span></h1>
        <p>Jelajahi pengalaman belajar yang lebih menarik melalui materi terstruktur, video pembelajaran, simulasi interaktif, dan latihan soal. Pahami konsep, eksplorasi ide, lalu temukan solusi dengan caramu sendiri.</p>
        <div class="hero-actions"><a href="login.php" class="btn btn-primary">Mulai Belajar <span aria-hidden="true">→</span></a><a href="#fitur" class="btn btn-outline">Jelajahi Fitur <span aria-hidden="true">↓</span></a></div>
        <div class="hero-note"><div class="note-symbols" aria-hidden="true"><span>∑</span><span>π</span><span>√</span></div><span>Belajar · Eksplorasi · Berlatih dalam satu platform</span></div>
      </div>
      <div class="hero-art" role="img" aria-label="Ilustrasi visualisasi grafik matematika">
        <div class="art-halo"></div>
        <div class="learning-board">
          <div class="board-head"><span>MATHLEARN / EXPLORE</span><span class="board-tag">KELAS X</span></div>
          <div class="board-title">f(x) = <span>ax² + bx + c</span></div>
          <div class="board-subtitle">Visualisasikan fungsi dan temukan polanya.</div>
          <div class="graph-panel"><svg viewBox="0 0 380 140" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="graphFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#62dce9" stop-opacity=".34"/><stop offset="1" stop-color="#62dce9" stop-opacity="0"/></linearGradient></defs><path d="M0 112 C48 112 64 96 100 89 S154 45 190 52 S248 79 282 49 S340 22 380 12 L380 140 L0 140Z" fill="url(#graphFill)"/><path d="M0 112 C48 112 64 96 100 89 S154 45 190 52 S248 79 282 49 S340 22 380 12" fill="none" stroke="#66dce9" stroke-width="3" stroke-linecap="round"/><path d="M0 35H380M0 75H380M0 115H380M95 0V140M190 0V140M285 0V140" stroke="#fff" stroke-opacity=".13" stroke-dasharray="4 7"/></svg></div>
          <div class="board-foot"><span>CONCEPT VISUALIZATION</span><span>● INTERACTIVE</span></div>
        </div>
        <span class="float-math float-one" aria-hidden="true">π</span><span class="float-math float-two" aria-hidden="true">√x</span><span class="float-math float-three" aria-hidden="true">∑</span>
        <span class="art-caption">EXPLORE · UNDERSTAND · PRACTICE</span>
      </div>
    </div>
  </section>

  <section class="section features-section" id="fitur">
    <div class="wrap">
      <div class="section-heading"><span class="section-kicker">PENGALAMAN BELAJAR</span><h2>Lebih dari sekadar membaca materi.</h2><p>Gunakan berbagai fasilitas pembelajaran MathLearn untuk memahami konsep matematika melalui pengalaman yang lebih aktif dan menyenangkan.</p></div>
      <div class="feature-grid">
        <article class="feature-card"><div class="feature-icon"><svg viewBox="0 0 24 24"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z"/><path d="M4 5.5v16M8 7h8M8 11h8"/></svg></div><h3>Materi Terstruktur</h3><p>Pelajari materi dan pembahasan matematika secara bertahap sesuai pembelajaran kelas X.</p></article>
        <article class="feature-card"><div class="feature-icon"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/></svg></div><h3>Video Pembelajaran</h3><p>Perkuat pemahaman melalui media video yang membantu menjelaskan konsep.</p></article>
        <article class="feature-card"><div class="feature-icon"><svg viewBox="0 0 24 24"><path d="M3 18h18M5 16l4-5 3 2 6-8"/><path d="M17 5h1v1"/><circle cx="9" cy="11" r="1"/><circle cx="12" cy="13" r="1"/></svg></div><h3>Simulasi Interaktif</h3><p>Eksplorasi konsep dan visualisasi matematika melalui simulasi yang dapat dicoba langsung.</p></article>
        <article class="feature-card"><div class="feature-icon"><svg viewBox="0 0 24 24"><path d="M8 4h8M8 2h8v4H8zM6 5H4v16h16V5h-2"/><path d="m8 12 2 2 5-5M8 17h8"/></svg></div><h3>Kuis & Evaluasi</h3><p>Uji pemahaman dan latih kemampuan menyelesaikan soal melalui kuis pembelajaran.</p></article>
      </div>
    </div>
  </section>

  <section class="section learning-section" id="materi">
    <div class="wrap learning-layout">
      <div class="learning-copy"><span class="section-kicker">JELAJAHI PEMBELAJARAN</span><h2>Pahami konsep, selangkah demi selangkah.</h2><p>MathLearn menghadirkan ruang belajar Matematika kelas X yang menggabungkan materi, media pembelajaran, simulasi, dan evaluasi. Kamu dapat belajar secara bertahap dan mengulang materi sesuai kebutuhan.</p><a href="login.php" class="btn btn-primary">Lihat Pembelajaran <span aria-hidden="true">→</span></a></div>
      <div class="topic-grid">
        <div class="topic-card"><span class="topic-icon">ƒ</span><span><strong>Materi Matematika</strong><small>Pelajari konsep secara terstruktur</small></span></div>
        <div class="topic-card"><span class="topic-icon">▶</span><span><strong>Media Pembelajaran</strong><small>Belajar melalui konten visual</small></span></div>
        <div class="topic-card"><span class="topic-icon">∿</span><span><strong>Simulasi</strong><small>Eksplorasi konsep secara interaktif</small></span></div>
        <div class="topic-card"><span class="topic-icon">✓</span><span><strong>Latihan & Evaluasi</strong><small>Periksa pemahamanmu</small></span></div>
      </div>
    </div>
  </section>

  <section class="wrap cta-section" id="tentang">
    <div class="cta-panel"><div class="cta-copy"><h2>Siap memulai pengalaman belajar baru?</h2><p>Masuk ke MathLearn dan jelajahi pembelajaran Matematika kelas X.</p></div><a href="login.php" class="btn">Masuk ke MathLearn <span aria-hidden="true">→</span></a></div>
  </section>
</main>
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-main"><div class="footer-brand"><span class="footer-mini-logo">M</span><span>MathLearn · Interactive Mathematics Learning</span></div><div class="footer-copy"><strong>SMA Swasta Katolik Cinta Kasih</strong><br>Media Pembelajaran Matematika Interaktif · Kelas X</div></div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> MathLearn. Seluruh hak cipta dilindungi.</span><span>Belajar · Eksplorasi · Berlatih</span></div>
  </div>
</footer>
</body>
</html>
