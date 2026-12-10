MATHLEARN - TAHAP 6A: MANAJEMEN SIMULASI OLEH GURU

Fitur:
- Guru membuat simulasi persamaan linear y = ax + b.
- Guru memilih materi miliknya, mengisi judul, deskripsi, petunjuk, koefisien a,
  konstanta b, rentang nilai x, dan status draft/publikasi/arsip.
- Guru dapat melihat daftar simulasi, mengedit, dan menghapus simulasi miliknya.
- Siswa hanya melihat simulasi berstatus publikasi dan materi induk berstatus publikasi.
- Halaman simulasi siswa membaca nilai a, b, dan rentang x dari database, bukan nilai statis.
- Kuis contoh statis di halaman simulasi siswa dihilangkan. Pengelolaan kuis akan dibuat pada Tahap 6B.

PENTING - MIGRASI DATABASE:
1. Buka phpMyAdmin: http://localhost/phpmyadmin
2. Pilih database db_mathlearn.
3. Buka tab Import.
4. Pilih file database/migration_tahap6a_simulasi.sql dari ZIP.
5. Klik Import/Go dan pastikan tidak ada pesan error.
   Jangan import ulang database utama dan jangan hapus tabel yang sudah ada.

PEMASANGAN FILE:
1. Backup folder C:\xampp\htdocs\mathlearn.
2. Ekstrak ZIP ini.
3. Salin folder mathlearn ke C:\xampp\htdocs\ lalu pilih Replace.
4. Pastikan migrasi SQL sudah berhasil.
5. Login sebagai Guru dan buka Dashboard > Manajemen Simulasi.
6. Buat simulasi, pilih materi milik guru, isi koefisien/konstanta dan rentang x.
7. Pilih status Publikasi lalu simpan.
8. Login sebagai Siswa > Simulasi Matematika untuk melihat simulasi yang dipublikasikan.

Alamat Guru:
http://localhost/mathlearn/guru/simulasi/index.php
Alamat Siswa:
http://localhost/mathlearn/siswa/simulasi/index.php

Batasan versi ini:
- Jenis simulasi yang didukung sekarang adalah persamaan linear y = ax + b.
- Simulasi bersifat eksplorasi mandiri; belum menyimpan aktivitas atau skor siswa.
- Kuis dan penyimpanan nilai siswa akan dikembangkan pada Tahap 6B dan seterusnya.
