MATHLEARN - TAHAP 4: MATERI PEMBELAJARAN
=======================================

Fitur baru:
- Kartu Materi Pembelajaran pada dashboard guru sekarang dapat diklik.
- Guru dapat menambahkan Bab, Subbab, dan Materi.
- Materi dapat disimpan sebagai Draft atau dipublikasikan.
- Guru dapat melihat daftar materi yang dibuat oleh akunnya.
- Siswa dapat melihat daftar materi yang sudah dipublikasikan dan membaca detailnya.

CARA MEMASANG DI XAMPP
1. Backup folder C:\xampp\htdocs\mathlearn terlebih dahulu.
2. Ekstrak ZIP ini.
3. Salin folder mathlearn ke C:\xampp\htdocs\ dan izinkan replace file yang diminta.
4. Jangan import ulang file database SQL dan jangan menghapus database db_mathlearn.
5. Pastikan Apache dan MySQL berjalan di XAMPP.
6. Buka http://localhost/mathlearn/guru/dashboard.php dan login sebagai guru.
7. Klik kartu Materi Pembelajaran.

CARA MENGGUNAKAN
1. Tambah Bab pada mata pelajaran yang tersedia (database awal menyediakan Matematika).
2. Tambah Subbab dan pilih Bab yang baru dibuat.
3. Tambah Materi dan pilih Subbab.
4. Isi judul, tujuan, isi materi, dan ringkasan.
5. Pilih Draft untuk menyimpan tanpa ditampilkan kepada siswa, atau Publikasikan agar dapat dibaca siswa.
6. Login sebagai siswa dan buka kartu Materi Matematika untuk melihat materi publikasi.

CATATAN
- Fitur menggunakan tabel bab, subbab, materi dan mata_pelajaran yang sudah ada di db_mathlearn.
- Tidak diperlukan perubahan skema database dan tidak perlu mengimpor SQL lagi.
- Akun guru harus memiliki pasangan record pada tabel guru yang terhubung ke users.id_user.
- Media Multimedia dan Evaluasi Siswa masih belum dibuat pada tahap ini.

PEMBARUAN FITUR MATERI (VERSI 2)
- Daftar Materi Saya kini memiliki tombol Edit.
- Guru dapat mengubah isi, tujuan, ringkasan, urutan, subbab, dan status materi.
- Tombol Publikasikan mengubah status Draft/Arsip menjadi publikasi.
- Tombol Jadikan Draft menarik materi dari tampilan siswa.
- Aksi edit dan perubahan status dibatasi hanya untuk materi milik guru yang sedang login.
- Data materi lama tidak perlu dibuat ulang; setelah memasang versi ini, materi yang sudah tersimpan tetap ada.
