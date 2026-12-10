-- Tambahkan status kelas (jalankan sekali di phpMyAdmin pada database MathLearn)
ALTER TABLE kelas ADD COLUMN status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif' AFTER keterangan;
