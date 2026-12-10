MATHLEARN - PAKET TAHAP 2
==========================

Isi paket:
- Koneksi database db_mathlearn
- Autentikasi login berbasis session
- Pengalihan dashboard berdasarkan role admin/guru/siswa
- Logout
- Halaman setup untuk membuat Admin pertama
- Dashboard sementara untuk Admin, Guru, dan Siswa
- Tampilan login responsif

PERSYARATAN:
- XAMPP dengan Apache dan MySQL/MariaDB aktif
- PHP dengan ekstensi mysqli aktif
- Database db_mathlearn sudah dibuat dan memiliki tabel users
  (gunakan database SQL yang telah disiapkan pada tahap sebelumnya)

CARA INSTALASI:
1. Ekstrak folder mathlearn ke:
   C:\xampp\htdocs\mathlearn

2. Pastikan database db_mathlearn sudah ada di phpMyAdmin.
   File ini tidak mengimpor ulang database agar data yang sudah ada tidak tertimpa.

3. Buka config/database.php.
   Pengaturan bawaan XAMPP:
   host=localhost, username=root, password kosong,
   database=db_mathlearn.
   Sesuaikan jika konfigurasi MySQL di komputer berbeda.

4. Jalankan Apache dan MySQL dari XAMPP.

5. Buka:
   http://localhost/mathlearn/setup_admin.php

6. Buat akun Admin dengan password minimal 8 karakter.

7. Setelah akun Admin berhasil dibuat, HAPUS setup_admin.php
   dari folder proyek.

8. Buka:
   http://localhost/mathlearn/login.php
   Login menggunakan akun Admin yang baru dibuat.

CATATAN KEAMANAN:
- Password disimpan menggunakan password_hash() dan diverifikasi
  menggunakan password_verify().
- Jangan membagikan password akun.
- Jangan biarkan setup_admin.php tetap tersedia setelah setup.
- Folder proyek ini merupakan paket pengembangan lokal; sebelum
  dipasang ke server publik, perlu penguatan keamanan tambahan.
- Dashboard Admin/Guru/Siswa masih berupa halaman awal sementara.
  Fitur manajemen dan pembelajaran akan dikembangkan bertahap.

JIKA KONEKSI GAGAL:
- Pastikan MySQL aktif di XAMPP.
- Pastikan database bernama db_mathlearn.
- Periksa username/password di config/database.php.
- Pastikan tabel users tersedia.
