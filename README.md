CATAT KAS — SISTEM PENCATATAN ARUS KAS UMKM
============================================
Versi lokal: PHP 8.x (mysqli), MySQL/MariaDB, HTML5, CSS, Bootstrap 5.3.8.
Tidak memerlukan hosting, domain publik, Composer, atau login.

CARA MENJALANKAN
1. Ekstrak ZIP. Letakkan folder catatkas di C:\laragon\www\ sehingga
   file utama berada di C:\laragon\www\catatkas\index.php.
2. Buka Laragon. Klik Start All untuk menjalankan web server dan MySQL.
3. Buka Database (HeidiSQL). Hubungkan ke database lokal. Konfigurasi
   default yang diasumsikan: host 127.0.0.1, user root, password kosong,
   port 3306. Jika berbeda, sesuaikan pengaturan di awal index.php.
4. Buka database.sql dengan editor teks, salin seluruh isinya ke tab Query
   di HeidiSQL, lalu jalankan seluruh query (F9). Refresh daftar database.
   Alternatif: import database.sql melalui phpMyAdmin.
5. Reload web server Laragon agar Auto Virtual Hosts mendeteksi folder.
6. Buka http://catatkas.test atau http://localhost/catatkas/.
   Jika Laragon memaksa HTTPS, gunakan https://catatkas.test.
7. Data awal kosong. Mulai mengisi transaksi dari form di halaman web.

SKENARIO DEMONSTRASI (gunakan database yang masih kosong)
- Tambahkan Modal awal: Pemasukan, 1000000.
- Tambahkan Beli stok barang: Pengeluaran, 450000.
- Tambahkan Penjualan harian: Pemasukan, 500000.
- Harapan: total pemasukan Rp1.500.000, pengeluaran Rp450.000,
  saldo Rp1.050.000. Tanggal boleh dipilih sendiri.
- Refresh halaman: tidak ada transaksi ganda.
- Coba hapus Beli stok barang lalu pilih Batal: data tetap ada.
- Hapus Beli stok barang dan konfirmasi: saldo menjadi Rp1.500.000.
- Coba nominal 0 atau negatif: harus ditolak.
- Tutup dan buka ulang halaman: transaksi tersimpan di database.

STRUKTUR
index.php    : koneksi, fungsi PHP, proses tambah/hapus, SELECT SUM,
               dashboard HTML, CSS, dan konfirmasi hapus JavaScript.
database.sql : pembuatan database dan tabel (tanpa data contoh).
README.txt   : panduan ini.

CATATAN
- Bootstrap dimuat melalui CDN; jika internet mati, CSS internal menjaga
  tampilan inti dan seluruh operasi PHP/MySQL tetap dapat digunakan.
- Saldo kas = total pemasukan - pengeluaran; bukan laba bersih akuntansi.
- Tidak ada fitur edit sesuai spesifikasi. Koreksi dengan hapus dan input ulang.
- Query mutasi memakai prepared statement, validasi, POST, CSRF token,
  serta Post/Redirect/Get. Output teks di-escape dengan htmlspecialchars.
- Versi ini untuk demo lokal tanpa autentikasi, bukan untuk server publik.
- Jika catatkas.test tidak terbuka, coba localhost/catatkas/. Periksa
  Apache/Nginx, pengaturan Auto Virtual Hosts, lokasi folder, dan port.
- Jika database belum terhubung, cek MySQL, database.sql, mysqli, user,
  password, dan port. Rincian error ditulis ke log PHP.
