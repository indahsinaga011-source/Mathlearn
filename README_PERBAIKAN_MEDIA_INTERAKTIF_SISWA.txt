PERBAIKAN MENU MEDIA INTERAKTIF SISWA

Penyebab:
Kartu Media Interaktif di siswa/dashboard.php sebelumnya berupa elemen <article> nonaktif,
sehingga memang tidak memiliki tautan tujuan.

Perbaikan:
- Kartu Media Interaktif kini menjadi tautan ke siswa/media/index.php.
- Halaman siswa/media/index.php menampilkan video YouTube dan gambar dari media_pembelajaran.
- Hanya media dari materi berstatus publikasi dan tersedia untuk kelas siswa yang ditampilkan.
- Siswa dapat membuka materi induk dari setiap kartu media.
- Tidak ada perubahan database/SQL.

Pemasangan:
1. Backup folder C:\xampp\htdocs\mathlearn.
2. Ekstrak ZIP ini.
3. Salin folder mathlearn ke C:\xampp\htdocs\ dan pilih Replace.
4. Tidak perlu import SQL ulang.
5. Login sebagai Siswa dan klik Media Interaktif.
6. Jika belum ada media, halaman menampilkan pesan bahwa guru perlu menambahkan video/gambar terlebih dahulu.

Alamat halaman:
http://localhost/mathlearn/siswa/media/index.php
