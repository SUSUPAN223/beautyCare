# Beauty Caré E-Commerce

Aplikasi toko online berbasis PHP 8.1+, MySQL, dan Apache. Source route terpusat di `routes/web.php`; semua request web masuk melalui front controller `public/index.php`.

## Persyaratan

- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`, `fileinfo`, dan `mbstring` (ekstensi PHP standar untuk aplikasi ini juga harus aktif).
- MySQL 8+ atau MariaDB yang kompatibel.
- Composer 2.
- Untuk XAMPP: Apache dengan `mod_rewrite` dan `AllowOverride All` aktif.

## Clone dan instalasi lokal (XAMPP di Windows)

1. Clone repo ke folder di dalam document root Apache, misalnya:

   ```powershell
   cd C:\xampp\htdocs
   git clone <URL-REPOSITORY> beauty-care
   cd beauty-care
   ```

2. Pasang dependency PHP:

   ```powershell
   composer install
   ```

   Jangan menghapus `composer.lock`; Composer menggunakannya untuk memasang versi dependency yang konsisten.

3. Salin `.env.example` menjadi `.env`:

   ```powershell
   Copy-Item .env.example .env
   ```

   Biarkan `APP_URL=` kosong untuk deteksi otomatis. Jika Apache memakai port atau host khusus, isi `APP_URL` dengan alamat **sampai folder `public`**, misalnya `http://localhost/beauty-care/public`.

4. Jalankan Apache dan MySQL dari XAMPP. Buat database bernama `glowe_ecommerce` melalui phpMyAdmin atau MySQL, lalu import file **`db/glowe_ecommerce.sql`**. File SQL tersebut menyediakan struktur aplikasi, data awal, akun seed, data wilayah/kode pos, dan tabel verifikasi nomor telepon.

5. Pastikan PHP dapat menulis ke `storage/` dan folder upload berikut. Buat folder bila belum ada:

   ```powershell
   New-Item -ItemType Directory -Force storage\logs, storage\security, public\uploads\products, public\uploads\payments
   ```

6. Atur koneksi database di `.env` jika nilai bawaan XAMPP Anda berbeda:

   ```dotenv
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=glowe_ecommerce
   DB_USER=root
   DB_PASS=
   ```

   Untuk verifikasi nomor melalui gateway WhatsApp Express, konfigurasi `.env` juga harus berisi:

   ```dotenv
   WA_METHOD=webhook
   WEBHOOK_URL=https://abssbot.rbhost.my.id/kirim-notif
   WEBHOOK_SECRET=isi_secret_yang_sama_dengan_API_KEY_di_config_js_bot
   ```

   Gateway harus aktif dan endpoint `/kirim-notif` dapat dijangkau dari server PHP. Endpoint menerima header `x-api-key` serta JSON `target` dan `message`. Nilai `WEBHOOK_SECRET` harus sama persis dengan `API_KEY` pada `config.js` bot. `.env.example` tidak berisi secret aktif; isi secret hanya pada `.env` lokal. Jangan gunakan nilai fallback/default secret pada production.

7. Buka `http://localhost/beauty-care/public/`. Link internal dan route aplikasi memakai prefix URL tersebut secara otomatis. Jika ingin URL lebih pendek (`http://localhost/beauty-care/`), arahkan Apache VirtualHost/DocumentRoot langsung ke folder `beauty-care/public` dan sesuaikan `APP_URL`.

### Pilihan menjalankan tanpa Apache (PHP built-in server)

Dari root repository, jalankan:

```powershell
php -S 127.0.0.1:8000 -t public public/router.php
```

Buka `http://127.0.0.1:8000/`. Built-in server tidak memakai `.htaccess`; `public/router.php` meneruskan route aplikasi ke front controller dan membiarkan asset fisik dilayani langsung.

## Route dan troubleshooting

- Route halaman didefinisikan di `routes/web.php` dengan path seperti `/catalog`, `/login`, `/admin/orders`. Jangan menambahkan prefix `public` atau nama folder project ke key route.
- Apache memakai `public/.htaccess`; pastikan `mod_rewrite` aktif dan konfigurasi Apache mengizinkan `.htaccess` (`AllowOverride All`). Restart Apache setelah mengubah konfigurasi.
- Jika klik menu kembali ke home atau 404, periksa `APP_URL` di `.env`: URL harus menunjuk ke base aplikasi yang sama, termasuk subfolder dan `/public` bila public adalah subfolder URL. Untuk instalasi biasa, paling mudah kosongkan `APP_URL` agar terdeteksi otomatis.
- Jangan memakai URL absolut yang menunjuk folder komputer developer lain. File `.env` bersifat lokal dan tidak dibagikan lewat Git; setiap orang membuatnya sendiri dari `.env.example`.
- Setelah mengubah definisi route, pastikan link/form memakai path yang sama dengan `routes/web.php` dan ada aturan akses yang sesuai.
- Detail error PHP dicatat di `storage/logs/php-error.log`. Saat troubleshooting lokal, `APP_ENV=local` mengaktifkan pesan koneksi database yang lebih informatif.

## Akun awal

Dump `db/glowe_ecommerce.sql` memiliki akun Head Admin `Owner@gmail.com`; dump tersebut **tidak** membuat akun Admin. Hash password pada dump bukan password plaintext yang dapat dicantumkan di README. Bila memerlukan akun Admin standar, setelah import dump jalankan migrasi `migrations/upgrade_schema_head_admin.sql` (lihat bagian berikut). Migrasi membuat/memperbarui akun:

- Head Admin: `owner@gmail.com`
- Password Awal: `beauty123`


Migrasi melindungi satu identitas Head Admin; jika database sudah memiliki Head Admin lain, migrasi berhenti dan memerlukan peninjauan manual. Ganti password seed setelah login pertama dan jangan gunakan kredensial seed di production.

## Migrasi yang tersedia

`migrations/upgrade_schema_head_admin.sql` adalah migrasi upgrade untuk database lama. **Jangan jalankan** di atas database baru yang telah diimpor dari dump saat ini kecuali memang sedang melakukan upgrade dan sudah membuat backup.

## Data wilayah dan kode pos

Dump `db/glowe_ecommerce.sql` sudah memuat data referensi yang diambil dari [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah) dan [cahyadsn/wilayah_kodepos](https://github.com/cahyadsn/wilayah_kodepos), pada tabel InnoDB `wilayah` dan `wilayah_kodepos`. Jangan import ulang file sumber di atas database yang sama.

Alamat menyimpan `kode_wilayah` desa/kelurahan serta `is_default`. Aplikasi harus mengatur alamat default dalam transaksi: nonaktifkan default lama milik user, kemudian set alamat tujuan sebagai default.

Tabel `phone_verifications` menyimpan hash OTP, batas waktu, jumlah percobaan, dan status pemakaian. TTL untuk implementasi verifikasi ditetapkan 60 detik; kode harus diverifikasi server-side terhadap `expires_at` dan hanya dapat digunakan sekali. Konfigurasi pengiriman WhatsApp disiapkan melalui `.env` (`WA_METHOD`, `WEBHOOK_URL`, `WEBHOOK_SECRET`, `FONNTE_TOKEN`). Format payload/auth webhook harus mengikuti dokumentasi penyedia, bukan ditebak.

## Fitur

- Registrasi/login dan area pelanggan.
- Katalog, pencarian produk, keranjang, alamat, checkout, dan ongkir.
- Pembayaran dan upload bukti transfer, verifikasi admin, invoice HTML/PDF.
- Manajemen produk, stok, brand, kategori, dan tarif pengiriman.
- Riwayat pesanan/pembayaran, laporan, dan log admin.

## Catatan keamanan

- `.env`, log, SQL dump, dan direktori internal dilindungi dari akses HTTP oleh aturan Apache; jangan pindahkan document root ke root repository. Document root publik harus `public/`.
- Simpan backup database sebelum mengimpor ulang atau menjalankan migrasi.
- Gunakan HTTPS, password unik, dan `APP_ENV=production` untuk deployment.