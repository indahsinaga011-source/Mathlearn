MATHLEARN - FITUR UPLOAD, BACA, DAN DOWNLOAD PDF
=================================================

FITUR:
1. Guru dapat mengunggah satu atau beberapa dokumen PDF ke sebuah materi (unggah lagi saat edit untuk menambahkan dokumen lain).
2. Format yang diterima hanya PDF dengan pemeriksaan ekstensi dan MIME type.
3. Batas ukuran aplikasi: 10 MB per file.
4. Guru dapat melihat daftar dokumen PDF yang terhubung dengan materi dan menghapus dokumen.
5. Siswa dapat membaca PDF langsung di halaman materi melalui PDF viewer browser.
6. Siswa dapat membuka PDF di tab baru dan mengunduh PDF.
7. File disajikan melalui endpoint yang memeriksa login, status publikasi, dan hak akses kelas siswa.
8. File tidak dapat diakses langsung melalui URL folder uploads.

DATABASE:
- Tidak perlu menjalankan SQL baru.
- Fitur menggunakan tabel media_pembelajaran yang sudah tersedia pada database db_mathlearn.
- Kolom yang dipakai: id_materi, jenis_media='dokumen', judul_media, file_media, deskripsi, urutan.
- Jangan import ulang db_mathlearn.sql ke database yang sudah berisi data, karena file SQL proyek merupakan skrip pembuatan ulang database.

INSTALASI:
1. Backup folder C:\xampp\htdocs\mathlearn terlebih dahulu.
2. Ekstrak ZIP ini.
3. Salin folder mathlearn dari ZIP ke C:\xampp\htdocs\ lalu pilih Replace.
4. Pastikan folder C:\xampp\htdocs\mathlearn\uploads\materi_pdf tersedia dan dapat ditulisi oleh Apache.
5. Jangan hapus atau import ulang database db_mathlearn.
6. Login sebagai Guru, buka Materi Pembelajaran, lalu tambah atau edit materi.
7. Pilih file PDF di bagian Upload Modul PDF, lalu simpan materi.
8. Jika ingin siswa melihat file, ubah status materi menjadi Publikasi.
9. Login sebagai Siswa, buka Materi Matematika, lalu pilih Mulai Belajar.

PENGATURAN PHP JIKA FILE BESAR DITOLAK:
Buka file php.ini melalui XAMPP Control Panel > Apache > Config > PHP (php.ini).
Pastikan nilai berikut minimal:
  upload_max_filesize = 10M
  post_max_size = 12M
  max_file_uploads = 20
Simpan, kemudian restart Apache.

CATATAN:
- Batas upload pada kode adalah 10 MB.
- File PDF disimpan di uploads/materi_pdf dengan nama acak.
- File PDF lama tidak dihapus saat guru mengunggah PDF tambahan.
- Untuk menghapus PDF, gunakan tombol Hapus PDF pada halaman edit materi.
- Viewer PDF bergantung pada dukungan PDF bawaan browser. Jika pratinjau tidak tampil, siswa masih dapat memakai tombol Download PDF atau Buka PDF di tab baru.
