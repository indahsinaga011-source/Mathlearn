-- Migration penempatan materi ke kelas untuk MathLearn.
-- Jalankan melalui phpMyAdmin pada database db_mathlearn setelah backup.
-- Materi lama akan diberikan ke kelas Matematika yang ditugaskan kepada guru pemilik materi.
INSERT IGNORE INTO materi_kelas (id_materi, id_kelas)
SELECT m.id_materi, p.id_kelas
FROM materi m
JOIN subbab sb ON sb.id_subbab=m.id_subbab
JOIN bab b ON b.id_bab=sb.id_bab
JOIN mata_pelajaran mp ON mp.id_mapel=b.id_mapel
JOIN pengampu p ON p.id_guru=m.id_guru AND p.id_mapel=mp.id_mapel
WHERE mp.nama_mapel='Matematika';
