-- =========================================================
-- MathLearn - Database Media Pembelajaran Matematika
-- Kompatibel dengan MySQL/MariaDB pada XAMPP
-- Database: db_mathlearn
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_mathlearn
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_mathlearn;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS aktivitas_pengguna;
DROP TABLE IF EXISTS pengumuman;
DROP TABLE IF EXISTS progres_belajar;
DROP TABLE IF EXISTS jawaban_siswa;
DROP TABLE IF EXISTS percobaan_kuis;
DROP TABLE IF EXISTS kuis_soal;
DROP TABLE IF EXISTS kuis;
DROP TABLE IF EXISTS pilihan_jawaban;
DROP TABLE IF EXISTS soal;
DROP TABLE IF EXISTS latihan;
DROP TABLE IF EXISTS media_pembelajaran;
DROP TABLE IF EXISTS materi_kelas;
DROP TABLE IF EXISTS materi;
DROP TABLE IF EXISTS subbab;
DROP TABLE IF EXISTS bab;
DROP TABLE IF EXISTS pengampu;
DROP TABLE IF EXISTS mata_pelajaran;
DROP TABLE IF EXISTS anggota_kelas;
DROP TABLE IF EXISTS kelas;
DROP TABLE IF EXISTS tahun_ajaran;
DROP TABLE IF EXISTS siswa;
DROP TABLE IF EXISTS guru;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- 1. USERS: akun admin, guru, dan siswa
-- =========================================================
CREATE TABLE users (
    id_user INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Simpan hasil password_hash() PHP, bukan password asli',
    role ENUM('admin','guru','siswa') NOT NULL,
    foto VARCHAR(255) NULL,
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================================
-- 2. GURU
-- =========================================================
CREATE TABLE guru (
    id_guru INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL UNIQUE,
    nip VARCHAR(30) NULL UNIQUE,
    no_hp VARCHAR(20) NULL,
    alamat TEXT NULL,
    CONSTRAINT fk_guru_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- 3. SISWA
-- =========================================================
CREATE TABLE siswa (
    id_siswa INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL UNIQUE,
    nis VARCHAR(30) NOT NULL UNIQUE,
    jenis_kelamin ENUM('L','P') NULL,
    tanggal_lahir DATE NULL,
    no_hp VARCHAR(20) NULL,
    alamat TEXT NULL,
    CONSTRAINT fk_siswa_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- 4. TAHUN AJARAN
-- =========================================================
CREATE TABLE tahun_ajaran (
    id_tahun_ajaran INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_tahun_ajaran VARCHAR(20) NOT NULL,
    semester ENUM('Ganjil','Genap') NOT NULL,
    status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'nonaktif',
    UNIQUE KEY uq_tahun_semester (nama_tahun_ajaran, semester)
) ENGINE=InnoDB;

-- =========================================================
-- 5. KELAS
-- =========================================================
CREATE TABLE kelas (
    id_kelas INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(30) NOT NULL,
    tingkat VARCHAR(10) NOT NULL DEFAULT 'X',
    id_tahun_ajaran INT UNSIGNED NOT NULL,
    keterangan VARCHAR(255) NULL,
    CONSTRAINT fk_kelas_tahun FOREIGN KEY (id_tahun_ajaran)
        REFERENCES tahun_ajaran(id_tahun_ajaran) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_kelas_tahun (nama_kelas, id_tahun_ajaran)
) ENGINE=InnoDB;

-- =========================================================
-- 6. ANGGOTA KELAS: riwayat penempatan siswa dalam kelas
-- =========================================================
CREATE TABLE anggota_kelas (
    id_anggota INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    tanggal_masuk DATE NULL,
    status ENUM('aktif','pindah','keluar') NOT NULL DEFAULT 'aktif',
    CONSTRAINT fk_anggota_siswa FOREIGN KEY (id_siswa)
        REFERENCES siswa(id_siswa) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_anggota_kelas FOREIGN KEY (id_kelas)
        REFERENCES kelas(id_kelas) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_siswa_kelas (id_siswa, id_kelas),
    KEY idx_anggota_kelas (id_kelas)
) ENGINE=InnoDB;

-- =========================================================
-- 7. MATA PELAJARAN
-- =========================================================
CREATE TABLE mata_pelajaran (
    id_mapel INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_mapel VARCHAR(100) NOT NULL,
    tingkat VARCHAR(10) NOT NULL DEFAULT 'X',
    kurikulum VARCHAR(50) NOT NULL DEFAULT 'Kurikulum Merdeka',
    deskripsi TEXT NULL
) ENGINE=InnoDB;

-- =========================================================
-- 8. PENGAMPU: guru mengajar mapel pada kelas/tahun tertentu
-- =========================================================
CREATE TABLE pengampu (
    id_pengampu INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_guru INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    id_mapel INT UNSIGNED NOT NULL,
    id_tahun_ajaran INT UNSIGNED NOT NULL,
    CONSTRAINT fk_pengampu_guru FOREIGN KEY (id_guru)
        REFERENCES guru(id_guru) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pengampu_kelas FOREIGN KEY (id_kelas)
        REFERENCES kelas(id_kelas) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_pengampu_mapel FOREIGN KEY (id_mapel)
        REFERENCES mata_pelajaran(id_mapel) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pengampu_tahun FOREIGN KEY (id_tahun_ajaran)
        REFERENCES tahun_ajaran(id_tahun_ajaran) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_pengampu (id_guru, id_kelas, id_mapel, id_tahun_ajaran)
) ENGINE=InnoDB;

-- =========================================================
-- 9. BAB
-- =========================================================
CREATE TABLE bab (
    id_bab INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_mapel INT UNSIGNED NOT NULL,
    judul_bab VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    urutan INT UNSIGNED NOT NULL DEFAULT 1,
    status ENUM('draft','publikasi','arsip') NOT NULL DEFAULT 'draft',
    CONSTRAINT fk_bab_mapel FOREIGN KEY (id_mapel)
        REFERENCES mata_pelajaran(id_mapel) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_bab_urutan (id_mapel, urutan)
) ENGINE=InnoDB;

-- =========================================================
-- 10. SUBBAB
-- =========================================================
CREATE TABLE subbab (
    id_subbab INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_bab INT UNSIGNED NOT NULL,
    judul_subbab VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    urutan INT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_subbab_bab FOREIGN KEY (id_bab)
        REFERENCES bab(id_bab) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_subbab_urutan (id_bab, urutan)
) ENGINE=InnoDB;

-- =========================================================
-- 11. MATERI
-- =========================================================
CREATE TABLE materi (
    id_materi INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_subbab INT UNSIGNED NOT NULL,
    id_guru INT UNSIGNED NOT NULL,
    judul_materi VARCHAR(150) NOT NULL,
    isi_materi LONGTEXT NULL,
    tujuan_pembelajaran TEXT NULL,
    ringkasan TEXT NULL,
    urutan INT UNSIGNED NOT NULL DEFAULT 1,
    status ENUM('draft','publikasi','arsip') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_materi_subbab FOREIGN KEY (id_subbab)
        REFERENCES subbab(id_subbab) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_materi_guru FOREIGN KEY (id_guru)
        REFERENCES guru(id_guru) ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_materi_status (status)
) ENGINE=InnoDB;

-- =========================================================
-- 12. MATERI_KELAS: menentukan kelas yang dapat mengakses materi
-- =========================================================
CREATE TABLE materi_kelas (
    id_materi_kelas INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_materi INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NOT NULL,
    CONSTRAINT fk_materikelas_materi FOREIGN KEY (id_materi)
        REFERENCES materi(id_materi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_materikelas_kelas FOREIGN KEY (id_kelas)
        REFERENCES kelas(id_kelas) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_materi_kelas (id_materi, id_kelas)
) ENGINE=InnoDB;

-- =========================================================
-- 13. MEDIA PEMBELAJARAN
-- =========================================================
CREATE TABLE media_pembelajaran (
    id_media INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_materi INT UNSIGNED NOT NULL,
    jenis_media ENUM('video','gambar','audio','animasi','simulasi','dokumen') NOT NULL,
    judul_media VARCHAR(150) NOT NULL,
    file_media VARCHAR(255) NULL,
    url_media VARCHAR(500) NULL,
    deskripsi TEXT NULL,
    urutan INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_media_materi FOREIGN KEY (id_materi)
        REFERENCES materi(id_materi) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_media_materi (id_materi)
) ENGINE=InnoDB;

-- =========================================================
-- 14. LATIHAN
-- =========================================================
CREATE TABLE latihan (
    id_latihan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_materi INT UNSIGNED NOT NULL,
    id_guru INT UNSIGNED NOT NULL,
    judul_latihan VARCHAR(150) NOT NULL,
    petunjuk TEXT NULL,
    status ENUM('draft','publikasi','arsip') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_latihan_materi FOREIGN KEY (id_materi)
        REFERENCES materi(id_materi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_latihan_guru FOREIGN KEY (id_guru)
        REFERENCES guru(id_guru) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 15. SOAL
-- Soal dapat dipakai pada latihan dan/atau kuis.
-- Untuk pilihan ganda, kunci ditentukan pada pilihan_jawaban.is_benar.
-- =========================================================
CREATE TABLE soal (
    id_soal INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_latihan INT UNSIGNED NULL,
    pertanyaan LONGTEXT NOT NULL,
    jenis_soal ENUM('pilihan_ganda','esai') NOT NULL DEFAULT 'pilihan_ganda',
    gambar_soal VARCHAR(255) NULL,
    pembahasan LONGTEXT NULL,
    bobot DECIMAL(6,2) NOT NULL DEFAULT 1.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_soal_latihan FOREIGN KEY (id_latihan)
        REFERENCES latihan(id_latihan) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- 16. PILIHAN JAWABAN
-- =========================================================
CREATE TABLE pilihan_jawaban (
    id_pilihan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_soal INT UNSIGNED NOT NULL,
    label CHAR(1) NOT NULL,
    pilihan TEXT NOT NULL,
    is_benar TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_pilihan_soal FOREIGN KEY (id_soal)
        REFERENCES soal(id_soal) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_pilihan_label (id_soal, label)
) ENGINE=InnoDB;

-- =========================================================
-- 17. KUIS
-- =========================================================
CREATE TABLE kuis (
    id_kuis INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_bab INT UNSIGNED NOT NULL,
    id_guru INT UNSIGNED NOT NULL,
    id_kelas INT UNSIGNED NULL,
    judul_kuis VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    durasi INT UNSIGNED NULL COMMENT 'Durasi dalam menit; NULL berarti tanpa batas waktu',
    nilai_minimum DECIMAL(5,2) NOT NULL DEFAULT 75.00,
    tanggal_mulai DATETIME NULL,
    tanggal_selesai DATETIME NULL,
    status ENUM('draft','aktif','selesai','arsip') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kuis_bab FOREIGN KEY (id_bab)
        REFERENCES bab(id_bab) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_kuis_guru FOREIGN KEY (id_guru)
        REFERENCES guru(id_guru) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_kuis_kelas FOREIGN KEY (id_kelas)
        REFERENCES kelas(id_kelas) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_kuis_status (status)
) ENGINE=InnoDB;

-- =========================================================
-- 18. KUIS_SOAL
-- =========================================================
CREATE TABLE kuis_soal (
    id_kuis_soal INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_kuis INT UNSIGNED NOT NULL,
    id_soal INT UNSIGNED NOT NULL,
    urutan INT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_kuissoal_kuis FOREIGN KEY (id_kuis)
        REFERENCES kuis(id_kuis) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_kuissoal_soal FOREIGN KEY (id_soal)
        REFERENCES soal(id_soal) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_kuis_soal (id_kuis, id_soal),
    UNIQUE KEY uq_kuis_urutan (id_kuis, urutan)
) ENGINE=InnoDB;

-- =========================================================
-- 19. PERCOBAAN_KUIS
-- =========================================================
CREATE TABLE percobaan_kuis (
    id_percobaan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_kuis INT UNSIGNED NOT NULL,
    id_siswa INT UNSIGNED NOT NULL,
    percobaan_ke INT UNSIGNED NOT NULL DEFAULT 1,
    nilai DECIMAL(5,2) NULL,
    jumlah_benar INT UNSIGNED NOT NULL DEFAULT 0,
    jumlah_salah INT UNSIGNED NOT NULL DEFAULT 0,
    waktu_mulai DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    waktu_selesai DATETIME NULL,
    status ENUM('mengerjakan','selesai','dibatalkan') NOT NULL DEFAULT 'mengerjakan',
    CONSTRAINT fk_percobaan_kuis FOREIGN KEY (id_kuis)
        REFERENCES kuis(id_kuis) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_percobaan_siswa FOREIGN KEY (id_siswa)
        REFERENCES siswa(id_siswa) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_percobaan_ke (id_kuis, id_siswa, percobaan_ke),
    KEY idx_percobaan_siswa (id_siswa)
) ENGINE=InnoDB;

-- =========================================================
-- 20. JAWABAN_SISWA
-- =========================================================
CREATE TABLE jawaban_siswa (
    id_jawaban INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_percobaan INT UNSIGNED NOT NULL,
    id_soal INT UNSIGNED NOT NULL,
    id_pilihan INT UNSIGNED NULL,
    jawaban_esai LONGTEXT NULL,
    is_benar TINYINT(1) NULL,
    nilai_diperoleh DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    dijawab_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jawaban_percobaan FOREIGN KEY (id_percobaan)
        REFERENCES percobaan_kuis(id_percobaan) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_jawaban_soal FOREIGN KEY (id_soal)
        REFERENCES soal(id_soal) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_jawaban_pilihan FOREIGN KEY (id_pilihan)
        REFERENCES pilihan_jawaban(id_pilihan) ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY uq_jawaban_percobaan_soal (id_percobaan, id_soal)
) ENGINE=InnoDB;

-- =========================================================
-- 21. PROGRES_BELAJAR
-- =========================================================
CREATE TABLE progres_belajar (
    id_progres INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_siswa INT UNSIGNED NOT NULL,
    id_materi INT UNSIGNED NOT NULL,
    status ENUM('belum','proses','selesai') NOT NULL DEFAULT 'belum',
    persentase DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    terakhir_diakses DATETIME NULL,
    CONSTRAINT fk_progres_siswa FOREIGN KEY (id_siswa)
        REFERENCES siswa(id_siswa) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_progres_materi FOREIGN KEY (id_materi)
        REFERENCES materi(id_materi) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_progres_siswa_materi (id_siswa, id_materi)
) ENGINE=InnoDB;

-- =========================================================
-- 22. PENGUMUMAN
-- =========================================================
CREATE TABLE pengumuman (
    id_pengumuman INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    judul VARCHAR(150) NOT NULL,
    isi TEXT NOT NULL,
    tanggal_publikasi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('draft','publikasi') NOT NULL DEFAULT 'draft',
    CONSTRAINT fk_pengumuman_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 23. AKTIVITAS_PENGGUNA
-- =========================================================
CREATE TABLE aktivitas_pengguna (
    id_aktivitas BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNSIGNED NOT NULL,
    aktivitas VARCHAR(255) NOT NULL,
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_aktivitas_user FOREIGN KEY (id_user)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_aktivitas_user_waktu (id_user, waktu)
) ENGINE=InnoDB;

-- =========================================================
-- DATA AWAL: mata pelajaran Matematika
-- =========================================================
INSERT INTO mata_pelajaran (nama_mapel, tingkat, kurikulum, deskripsi)
VALUES (
    'Matematika',
    'X',
    'Kurikulum Merdeka',
    'Mata pelajaran Matematika untuk siswa kelas X SMA.'
);

-- =========================================================
-- SELESAI
-- Catatan:
-- 1. Belum dibuat akun admin/guru/siswa.
-- 2. Buat akun melalui aplikasi PHP dengan password_hash().
-- 3. Isi tahun ajaran, kelas, guru, dan siswa sesuai data sekolah.
-- 4. Isi bab/subbab sesuai ATP dan perangkat ajar sekolah.
-- =========================================================
