<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
requireRole('admin');

$id_guru = (int)($_GET['id'] ?? $_POST['id_guru'] ?? 0);
$st = mysqli_prepare($conn, "SELECT g.id_guru, u.nama, u.status, g.nip FROM guru g JOIN users u ON u.id_user=g.id_user WHERE g.id_guru=? LIMIT 1");
mysqli_stmt_bind_param($st, "i", $id_guru);
mysqli_stmt_execute($st);
$guru = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
mysqli_stmt_close($st);
if (!$guru) { http_response_code(404); exit('Data guru tidak ditemukan.'); }

$years = mysqli_query($conn, "SELECT id_tahun_ajaran,nama_tahun_ajaran,semester,status FROM tahun_ajaran ORDER BY status DESC,nama_tahun_ajaran DESC,semester");
$selected_year = (int)($_POST['id_tahun_ajaran'] ?? $_GET['tahun'] ?? 0);
if (!$selected_year && $years && mysqli_num_rows($years)) {
    $first = mysqli_fetch_assoc($years);
    $selected_year = (int)$first['id_tahun_ajaran'];
    mysqli_data_seek($years, 0);
}
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $selected_year = (int)($_POST['id_tahun_ajaran'] ?? 0);
    $selected_classes = array_values(array_unique(array_filter(array_map('intval', $_POST['kelas'] ?? []))));
    $subject_name = 'Matematika';
    $level = 'X';

    $st = mysqli_prepare($conn, "SELECT id_tahun_ajaran FROM tahun_ajaran WHERE id_tahun_ajaran=? LIMIT 1");
    mysqli_stmt_bind_param($st, "i", $selected_year);
    mysqli_stmt_execute($st);
    $year_exists = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    if (!$year_exists) {
        $error = 'Tahun ajaran yang dipilih tidak valid.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            // Ensure the Math subject exists without creating duplicates.
            $st = mysqli_prepare($conn, "SELECT id_mapel FROM mata_pelajaran WHERE nama_mapel=? AND tingkat=? LIMIT 1");
            mysqli_stmt_bind_param($st, "ss", $subject_name, $level);
            mysqli_stmt_execute($st);
            $mapel = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
            mysqli_stmt_close($st);
            if (!$mapel) {
                $st = mysqli_prepare($conn, "INSERT INTO mata_pelajaran(nama_mapel,tingkat,kurikulum,deskripsi) VALUES(?,?, 'Kurikulum Merdeka', 'Mata pelajaran utama MathLearn')");
                mysqli_stmt_bind_param($st, "ss", $subject_name, $level);
                if (!mysqli_stmt_execute($st)) throw new Exception('Gagal membuat data mata pelajaran Matematika.');
                $id_mapel = mysqli_insert_id($conn);
                mysqli_stmt_close($st);
            } else {
                $id_mapel = (int)$mapel['id_mapel'];
            }

            // Remove only this teacher's Matematika assignment for the selected academic period.
            $st = mysqli_prepare($conn, "DELETE FROM pengampu WHERE id_guru=? AND id_mapel=? AND id_tahun_ajaran=?");
            mysqli_stmt_bind_param($st, "iii", $id_guru, $id_mapel, $selected_year);
            if (!mysqli_stmt_execute($st)) throw new Exception('Gagal memperbarui penugasan kelas.');
            mysqli_stmt_close($st);

            foreach ($selected_classes as $class_id) {
                $st = mysqli_prepare($conn, "SELECT id_kelas FROM kelas WHERE id_kelas=? AND id_tahun_ajaran=? AND tingkat=? AND status='aktif' LIMIT 1");
                mysqli_stmt_bind_param($st, "iis", $class_id, $selected_year, $level);
                mysqli_stmt_execute($st);
                $valid_class = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
                mysqli_stmt_close($st);
                if (!$valid_class) continue;
                $st = mysqli_prepare($conn, "INSERT INTO pengampu(id_guru,id_kelas,id_mapel,id_tahun_ajaran) VALUES(?,?,?,?)");
                mysqli_stmt_bind_param($st, "iiii", $id_guru, $class_id, $id_mapel, $selected_year);
                if (!mysqli_stmt_execute($st)) throw new Exception('Gagal menyimpan penugasan kelas.');
                mysqli_stmt_close($st);
            }
            mysqli_commit($conn);
            $success = 'Penugasan kelas Matematika berhasil disimpan.';
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

$classes = [];
$st = mysqli_prepare($conn, "SELECT k.id_kelas,k.nama_kelas,k.tingkat,k.keterangan,ta.nama_tahun_ajaran,ta.semester,ta.status,
 (SELECT COUNT(*) FROM anggota_kelas ak WHERE ak.id_kelas=k.id_kelas AND ak.status='aktif') jumlah_siswa,
 EXISTS(SELECT 1 FROM pengampu p JOIN mata_pelajaran m ON m.id_mapel=p.id_mapel WHERE p.id_guru=? AND p.id_kelas=k.id_kelas AND p.id_tahun_ajaran=k.id_tahun_ajaran AND m.nama_mapel='Matematika') assigned
 FROM kelas k JOIN tahun_ajaran ta ON ta.id_tahun_ajaran=k.id_tahun_ajaran
 WHERE k.id_tahun_ajaran=? AND k.tingkat='X' AND k.status='aktif' ORDER BY k.nama_kelas");
mysqli_stmt_bind_param($st, "ii", $id_guru, $selected_year);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
while ($row = mysqli_fetch_assoc($res)) $classes[] = $row;
mysqli_stmt_close($st);

$pageTitle = 'Kelola Kelas Guru';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading">
 <div><span class="eyebrow">AKADEMIK / PENUGASAN</span><h1>Kelola Kelas Guru</h1><p>Tentukan kelas yang diajar oleh guru untuk mata pelajaran Matematika.</p></div>
 <a class="button-secondary" href="index.php">← Kembali ke Data Guru</a>
</div>
<section class="panel form-panel">
 <div class="form-section-title"><h3>Profil Guru</h3></div>
 <div class="info-note"><strong><?=htmlspecialchars($guru['nama'])?></strong><p><?=htmlspecialchars($guru['nip'] ?: 'NIP belum diisi')?> · Status akun: <?=htmlspecialchars(ucfirst($guru['status']))?></p></div>
 <?php if($error):?><div class="alert-error"><?=htmlspecialchars($error)?></div><?php endif;?>
 <?php if($success):?><div class="flash-message"><?=htmlspecialchars($success)?></div><?php endif;?>
 <?php if(!$years||mysqli_num_rows($years)===0):?>
  <div class="info-note"><strong>Tahun ajaran belum tersedia.</strong><p>Tambahkan tahun ajaran dan kelas terlebih dahulu.</p><a class="button-primary" href="../tahun_ajaran/index.php">Kelola Tahun Ajaran</a></div>
 <?php else:?>
 <form method="GET" class="data-form" style="margin-bottom:18px">
  <input type="hidden" name="id" value="<?=$id_guru?>">
  <div class="field"><label>Tahun Ajaran & Semester *</label><select name="tahun" required>
   <?php while($ta=mysqli_fetch_assoc($years)):?><option value="<?=$ta['id_tahun_ajaran']?>" <?=$selected_year===(int)$ta['id_tahun_ajaran']?'selected':''?>><?=htmlspecialchars($ta['nama_tahun_ajaran'].' · '.$ta['semester'].($ta['status']==='aktif'?' · Aktif':''))?></option><?php endwhile;?>
  </select><small>Pilih periode untuk melihat kelas pada tahun ajaran tersebut.</small></div>
  <button class="button-secondary" type="submit">Tampilkan Kelas</button>
 </form>
 <form method="POST" class="data-form">
  <input type="hidden" name="csrf_token" value="<?=htmlspecialchars(csrfToken())?>">
  <input type="hidden" name="id_guru" value="<?=$id_guru?>">
  <input type="hidden" name="id_tahun_ajaran" value="<?=$selected_year?>">
  <div class="form-section-title separated"><h3>Mata Pelajaran</h3><p>Penugasan ini menggunakan Matematika tingkat X.</p></div>
  <div class="info-note"><strong>Matematika — Kelas X</strong><p>Centang kelas yang diajar guru ini. Perubahan akan menggantikan penugasan Matematika guru pada periode yang dipilih saja.</p></div>
  <div class="form-section-title separated"><h3>Pilih Kelas</h3><p><?=count($classes)?> kelas tersedia untuk periode ini.</p></div>
  <?php if(count($classes)):?>
  <div class="form-grid">
   <?php foreach($classes as $c):?>
   <label class="field class-card" style="display:flex;flex-direction:row;align-items:center;gap:14px;padding:16px;border:1px solid #dce5f4;border-radius:14px;background:#fff;cursor:pointer">
    <input class="class-choice" type="checkbox" name="kelas[]" value="<?=$c['id_kelas']?>" <?=!empty($c['assigned'])?'checked':''?> style="width:18px;height:18px">
    <span><strong><?=htmlspecialchars($c['nama_kelas'])?></strong><small style="display:block;color:#7184a2"><?=htmlspecialchars($c['nama_tahun_ajaran'].' · '.$c['semester'])?> · <?=((int)$c['jumlah_siswa'])?> siswa</small></span>
   </label>
   <?php endforeach;?>
  </div>
  <div class="form-actions"><a class="button-secondary" href="index.php">Batal</a><button class="button-primary" type="submit">Simpan Penugasan</button></div>
  <?php else:?>
   <div class="empty-state">Belum ada kelas tingkat X pada periode ini. Buat kelas terlebih dahulu melalui menu Data Kelas.</div>
  <?php endif;?>
 </form>
 <?php endif;?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
