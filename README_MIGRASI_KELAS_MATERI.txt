PATCH MATERI BERDASARKAN KELAS - MATHLEARN

1. Backup folder MathLearn dan database db_mathlearn.
2. Ekstrak ZIP ini, lalu salin folder mathlearn ke C:\xampp\htdocs\ (pilih Replace jika diminta).
3. Buka phpMyAdmin > database db_mathlearn > tab SQL.
4. Import/jalankan file database/migration_materi_kelas.sql.
5. Login sebagai Guru > Materi Pembelajaran. Form Materi kini memiliki pilihan kelas.
6. Edit materi lama dan pastikan kelas tujuan tercentang. Materi lama juga dipetakan oleh migration ke kelas yang ditugaskan kepada guru.
7. Login sebagai siswa dan uji: siswa hanya melihat materi yang dipetakan ke kelasnya.

Tabel materi_kelas sudah ada dalam schema database MathLearn yang digunakan pada ZIP terbaru; migration ini hanya mengisi relasi materi-kelas lama.
