-- MathLearn Tahap 6A: konfigurasi simulasi yang dikelola Guru.
-- Jalankan sekali pada database db_mathlearn yang sudah digunakan.
USE db_mathlearn;

CREATE TABLE IF NOT EXISTS simulasi_pembelajaran (
    id_simulasi INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_materi INT UNSIGNED NOT NULL,
    id_guru INT UNSIGNED NOT NULL,
    judul_simulasi VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    instruksi TEXT NULL,
    jenis_simulasi ENUM('linear') NOT NULL DEFAULT 'linear',
    koefisien DECIMAL(10,2) NOT NULL DEFAULT 2.00,
    konstanta DECIMAL(10,2) NOT NULL DEFAULT 3.00,
    nilai_min INT NOT NULL DEFAULT -5,
    nilai_max INT NOT NULL DEFAULT 10,
    nilai_awal INT NOT NULL DEFAULT 2,
    status ENUM('draft','publikasi','arsip') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_simulasi_materi FOREIGN KEY (id_materi)
        REFERENCES materi(id_materi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_simulasi_guru FOREIGN KEY (id_guru)
        REFERENCES guru(id_guru) ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_simulasi_status (status),
    KEY idx_simulasi_materi (id_materi)
) ENGINE=InnoDB;
