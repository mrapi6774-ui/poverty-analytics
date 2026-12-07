Analisis Data Perencanaan

Aplikasi web untuk memantau 36 indikator makro lintas wilayah (Nasional, Provinsi Kepulauan Bangka Belitung, dan Kabupaten/Kota) serta belanja APBD (Laravel 13, PHP 8.3, MySQL/MariaDB).

Ringkasan Fitur

Portal Publik (/):

Trend Waktu (Time Series)

Antar Wilayah (Cross-Section)

Analisis APBD & Efektivitas (status efektivitas berpatokan pada perubahan P0)

Korelasi (Scatter Plot) & kuadran prioritas

Panduan & Kamus 36 Indikator

Cetak Laporan PDF (/report/pdf)

Panel Admin (/admin/login, /admin/data-management):

Input, ubah, dan hapus data tahunan

Unduh template .xlsx 4 sheet (Nasional, Provinsi, Kabupaten/Kota) dan impor massal

Reset / hapus massal per wilayah dan tahun

Log aktivitas (/admin/activity-logs) dan ubah kata sandi (/admin/change-password)

Kebutuhan Sistem

PHP 8.3 (ekstensi pdo_mysql, mbstring, xml, zip, gd)

MySQL atau MariaDB

Composer

Instalasi Awal

Masuk ke folder proyek lalu pasang dependensi:

composer install


Salin .env.example menjadi .env, atur koneksi database, lalu isi nama aplikasi:

APP_NAME="Analisis Data Perencanaan"


Buat app key, jalankan migrasi, lalu isi data awal:

php artisan key:generate
php artisan migrate
php artisan db:seed


Jika DatabaseSeeder belum memanggil MasterDataSeeder, jalankan juga php artisan db:seed --class=MasterDataSeeder.

Aturan Pengisian Data

Gunakan template .xlsx terbaru (36 indikator); arsipkan template 26 indikator lama.

Nominal anggaran diisi Rupiah penuh tanpa Rp atau titik pemisah ribuan.

Indikator yang datanya belum rilis pada tahun tertentu dikosongkan selnya, jangan diisi 0.

Total Belanja Langsung (5.2) per urusan dihitung ulang otomatis dari sheet 3_Program_Belanja_5_2.

Operasional & Akun Admin

Login awal memakai akun hasil seeder (admin@bappeda.go.id), lalu segera ganti kata sandi lewat /admin/change-password.

Bersihkan data uji per wilayah/tahun lewat fitur reset di /admin/data-management.

Hindari php artisan migrate:fresh setelah data resmi masuk karena mengosongkan tabel.

Setelan Produksi (Server Kantor)

APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta


Setelah mengubah .env atau tampilan, jalankan:

php artisan config:clear
php artisan route:clear
php artisan view:clear
