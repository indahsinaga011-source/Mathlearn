MATHLEARN - TAHAP 3
===================

Tahap ini menambahkan:
- Dashboard Admin dengan statistik dari database
- Navigasi sidebar Admin
- Manajemen Guru (daftar, pencarian, tambah, edit)
- Aktivasi/nonaktivasi akun guru (soft disable; data tidak dihapus)
- Password guru disimpan menggunakan password_hash()
- Token CSRF pada form tambah/edit/perubahan status

INSTALASI:
1. Backup folder proyek mathlearn yang lama.
2. Ekstrak paket ZIP ini.
3. Salin/replace folder mathlearn ke C:\xampp\htdocs\mathlearn.
   Jangan menghapus database db_mathlearn yang sudah ada.
4. Pastikan config/database.php sesuai pengaturan MySQL XAMPP.
5. Pastikan login sebagai akun dengan role admin.
6. Buka http://localhost/mathlearn/admin/dashboard.php
7. Pilih Data Guru atau Tambah Guru.

PENTING:
- Paket ini tidak mengimpor ulang atau menghapus database.
- Skema database harus sama dengan database tahap sebelumnya (tabel users dan guru).
- Jika dashboard menampilkan angka nol, itu normal jika belum ada data guru/siswa/kelas/materi.
- Menu Data Siswa, Kelas, Tahun Ajaran, dan Mata Pelajaran masih placeholder untuk tahap berikutnya.
- Nonaktifkan akun guru, jangan menghapus record, agar relasi/riwayat data tetap aman.
- Untuk produksi, ganti path /mathlearn jika nama folder proyek berbeda dan lakukan hardening keamanan.
