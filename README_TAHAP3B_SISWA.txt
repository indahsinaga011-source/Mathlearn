MATHLEARN - MANAJEMEN SISWA

Instalasi:
1. Backup folder C:\xampp\htdocs\mathlearn.
2. Ekstrak ZIP ini dan salin/replace folder mathlearn ke C:\xampp\htdocs.
3. Jangan import ulang database dan jangan menghapus db_mathlearn.
4. Login sebagai Admin.
5. Buka http://localhost/mathlearn/admin/siswa/index.php.
6. Klik Tambah Siswa.

Fitur: daftar/pencarian siswa, tambah akun, edit profil, pilih kelas (jika data kelas tersedia), serta aktif/nonaktif akun.
Tabel yang digunakan: users, siswa, kelas, anggota_kelas. Password di-hash dengan password_hash().
Jika belum ada kelas, akun siswa tetap dapat dibuat tanpa memilih kelas.
