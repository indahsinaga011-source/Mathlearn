<?php
// Sidebar bersama untuk seluruh halaman Guru MathLearn.
$guruBase = $guruBase ?? '../';
$currentGuruPage = $currentGuruPage ?? '';
$guruNavBase = $guruNavBase ?? '';
$guruName = htmlspecialchars($_SESSION['nama'] ?? 'Guru Matematika', ENT_QUOTES, 'UTF-8');
$guruLinks = [
 ['dashboard','Dashboard','⌂','dashboard.php'],
 ['materi','Materi Pembelajaran','📚','materi/index.php'],
 ['media','Media Multimedia','🎬','media/index.php'],
 ['simulasi','Manajemen Simulasi','📈','simulasi/index.php'],
 ['evaluasi','Evaluasi / Quiz','📝','evaluasi/index.php'],
];
?>
<aside class="guru-sidebar">
  <div class="guru-brand"><div class="guru-brand-mark">M</div><div><strong>MathLearn</strong><small>TEACHER WORKSPACE</small></div></div>
  <div class="guru-menu-label">MENU UTAMA</div>
  <nav class="guru-nav">
    <?php foreach($guruLinks as $item): ?>
      <a class="guru-nav-link <?= $currentGuruPage === $item[0] ? 'active' : '' ?>" href="<?= htmlspecialchars($guruNavBase.$item[3], ENT_QUOTES, 'UTF-8') ?>">
        <span class="guru-nav-icon"><?= $item[2] ?></span><span><?= $item[1] ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="guru-sidebar-bottom">
    <div class="guru-profile"><div class="guru-avatar">S</div><div><strong><?= $guruName ?></strong><small>Guru Matematika</small></div></div>
    <a class="guru-logout" href="<?= htmlspecialchars($guruBase.'logout.php', ENT_QUOTES, 'UTF-8') ?>">↪ Keluar</a>
  </div>
</aside>
