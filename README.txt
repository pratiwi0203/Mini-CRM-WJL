WJL PACKAGING CRM - PETUNJUK INSTALASI

Kebutuhan: XAMPP (Apache + MySQL), PHP 7.4+.

1. Ekstrak folder Management_Pelanggan_WJL ke C:\xampp\htdocs\
2. Buka XAMPP, jalankan Apache dan MySQL.
3. Buka http://localhost/phpmyadmin
4. Pilih menu Import, pilih file database.sql dari folder Management_Pelanggan_WJL, lalu klik Import/Go.
   File ini membuat database Management_Pelanggan_WJL beserta tabel users, contacts, leads, followups.
5. Buka http://localhost/Management_Pelanggan_WJL/setup_admin.php satu kali untuk membuat akun awal.
6. Login melalui http://localhost/Management_Pelanggan_WJL/login.php
   Username: admin
   Password: admin123
7. Setelah berhasil membuat akun, hapus setup_admin.php dari folder demi keamanan.

Jika MySQL Anda memakai password, ubah $pass di config.php.
Alur penggunaan:
- Tambah Contacts terlebih dahulu (perusahaan/prospek).
- Tambah Packaging Leads dan hubungkan ke Contact.
- Catat komunikasi melalui Follow-ups.
- Dashboard menampilkan ringkasan data dan pipeline.

Catatan bisnis:
Nama modul dan kolom dirancang mengikuti contoh CRM pada slide. Kategori produk/layanan seperti dus/kotak kemasan hanya contoh pengisian; sesuaikan dengan katalog dan proses bisnis resmi perusahaan.
Keamanan untuk demo kelas: gunakan hanya data dummy, bukan data pelanggan asli.
