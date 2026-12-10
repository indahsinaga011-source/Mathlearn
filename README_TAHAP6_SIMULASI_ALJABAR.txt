MATHLEARN - TAHAP 6: SIMULASI MATEMATIKA INTERAKTIF

Berdasarkan ZIP MathLearn yang diberikan, tahap ini menambahkan:
1. Menu Simulasi Matematika pada dashboard siswa.
2. Simulasi persamaan y = 2x + 3 menggunakan slider nilai x (-5 sampai 10).
3. Hasil perhitungan dan langkah pengerjaan yang berubah langsung.
4. Penjelasan koefisien, variabel, dan konstanta.
5. Satu soal pemahaman dengan umpan balik langsung dan tombol coba lagi.

CATATAN TEKNIS:
- Tidak ada perubahan struktur database.
- Tidak perlu menjalankan/import SQL.
- Fitur simulasi ini berjalan di browser dengan JavaScript.
- Hasil latihan contoh ini belum disimpan sebagai nilai siswa.
- Akses dibatasi untuk akun dengan role siswa dan membutuhkan profil siswa di database.

CARA MEMASANG:
1. Backup folder C:\xampp\htdocs\mathlearn.
2. Ekstrak ZIP.
3. Salin folder mathlearn ke C:\xampp\htdocs\ dan pilih Replace.
4. Jangan menghapus database db_mathlearn.
5. Login sebagai Siswa.
6. Dari Dashboard Siswa klik kartu "Simulasi Matematika".

ALAMAT LANGSUNG:
http://localhost/mathlearn/siswa/simulasi/index.php

File yang ditambahkan:
- siswa/simulasi/index.php
- README_TAHAP6_SIMULASI_ALJABAR.txt

File yang diperbarui:
- siswa/dashboard.php
