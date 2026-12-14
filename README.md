# SportShop

SportShop adalah aplikasi e-commerce perlengkapan olahraga yang menyediakan sepatu olahraga, jersey, pakaian, tas, aksesoris, dan perlengkapan olahraga lainnya. Sistem terdiri dari backend Laravel REST API, panel admin web Laravel Blade, dan aplikasi Android berbasis Kotlin dengan Jetpack Compose.

## Menu Utama

Aplikasi Android memiliki lima menu pada navigasi bawah:

### 1. Beranda

- Sapaan pengguna.
- Tombol keranjang dengan jumlah item.
- Kolom pencarian produk.
- Banner promosi.
- Filter kategori produk.
- Daftar produk unggulan.
- Daftar produk terbaru.
- Daftar produk promo dan diskon.
- Daftar seluruh produk yang dapat difilter secara langsung.

### 2. Produk

- Tampilan grid dua kolom.
- Nama, merek, kategori, harga, diskon, stok, dan rating produk.
- Pencarian nama atau merek produk.
- Gambar produk dengan fallback jika gambar gagal dimuat.
- Tombol wishlist pada kartu produk.
- Pembukaan halaman detail melalui kartu produk.

### 3. Keranjang

- Daftar produk yang ditambahkan.
- Ukuran produk yang dipilih.
- Penambahan atau pengurangan jumlah item.
- Penghapusan satu produk.
- Penghapusan seluruh isi keranjang.
- Perhitungan subtotal.
- Akses menuju halaman checkout.
- Informasi khusus untuk pengguna yang belum login.

### 4. Wishlist

- Daftar produk favorit pengguna.
- Penghapusan produk dari wishlist.
- Informasi nama, merek, harga, diskon, rating, dan stok.
- Pembukaan detail produk melalui kartu produk.
- Informasi khusus untuk pengguna yang belum login.

### 5. Profil

- Avatar berupa inisial nama pengguna.
- Nama dan email pengguna.
- Jumlah pesanan.
- Jumlah wishlist.
- Menu Pesanan Saya.
- Menu Wishlist.
- Menu Edit Profil.
- Menu Ubah Password.
- Bantuan dan FAQ.
- Tentang Aplikasi.
- Logout.

## Halaman Autentikasi

### Splash Screen

Splash screen menampilkan identitas SportShop saat aplikasi dibuka dan menentukan apakah pengguna diteruskan ke beranda atau login.

### Login

Login menerima:

- Email.
- Password.
- Google Sign-In.
- Verifikasi Cloudflare Turnstile.
- Pemulihan password melalui kode OTP email.

### Register

Pendaftaran menerima:

- Nama lengkap.
- Email.
- Nomor telepon, opsional.
- Password.
- Konfirmasi password.

Setelah formulir dikirim, aplikasi mengirim kode OTP 6 digit ke email. Akun dibuat dan pengguna baru masuk ke beranda hanya setelah kode diverifikasi. Kode berlaku 10 menit dan dapat dikirim ulang setelah 60 detik.

Untuk mengirim email sungguhan bagi registrasi dan pemulihan password, atur mailer SMTP pada `backend/.env` (`MAIL_MAILER=smtp`, host, port, username, password, dan alamat pengirim), lalu jalankan `php artisan config:clear` dari folder backend. Jangan gunakan `MAIL_MAILER=log` untuk pengujian inbox karena kode hanya ditulis ke log Laravel. Jangan membagikan atau meng-commit kredensial email.

Jika lupa password, pilih **Lupa password?** di halaman login. Jika email terdaftar, kode OTP 6 digit dikirim ke alamat tersebut. Kode berlaku 10 menit dan percobaan kode dibatasi; setelah verifikasi, password baru disimpan dan token API lama dicabut. Respons permintaan dibuat sama untuk email terdaftar maupun tidak untuk mencegah enumerasi akun.

Pengguna yang berhasil login mendapatkan akses penuh ke keranjang, wishlist, profil, dan checkout. Pengguna belum login tetap dapat membuka beranda dan katalog, tetapi fitur yang membutuhkan akun akan diarahkan ke halaman login.

### Verifikasi Keamanan Cloudflare Turnstile

Login password, Google Sign-In, pendaftaran, dan permintaan reset password dari aplikasi Android memerlukan verifikasi Turnstile yang diverifikasi backend. Login admin website tidak memakai Turnstile; percobaan login tetap dibatasi. Untuk mengaktifkan Turnstile di aplikasi Android:

1. Buat widget Turnstile di Cloudflare dan daftarkan hostname yang digunakan aplikasi.
2. Salin Site Key dan Secret Key ke `backend/.env`:

   ```env
   TURNSTILE_SITE_KEY=site-key-dari-cloudflare
   TURNSTILE_SECRET_KEY=secret-key-dari-cloudflare
   TURNSTILE_HOSTNAME=shop.domain-anda.com
   ```

3. Pastikan hostname sama dengan host pada URL backend (`APP_URL`). Jika `TURNSTILE_HOSTNAME` kosong, backend memakai host `APP_URL`.
4. Jalankan `php artisan config:clear` dari folder `backend`, lalu buka ulang aplikasi.

Hostname harus berupa FQDN yang didaftarkan pada widget Cloudflare, misalnya `login.domain-anda.com`—bukan IP, `http://`/`https://`, port, atau path. Untuk pemakaian produksi, gunakan domain milik Anda yang dapat dijangkau melalui HTTPS. Endpoint konfigurasi aplikasi hanya mengirim Site Key dan hostname; Secret Key tetap di backend dan jangan dibagikan atau di-commit.

Widget login password dan Google memakai action `login`, pendaftaran memakai `register`, dan permintaan reset password memakai `password_reset`. Endpoint autentikasi Android tersebut dinonaktifkan bila Turnstile belum dikonfigurasi.

Catatan: test keys resmi Cloudflare ditujukan untuk pengujian, dan respons Siteverify-nya tidak menyertakan hostname/action yang diwajibkan oleh validasi backend SportShop. Karena itu test keys tidak dapat dipakai pada konfigurasi ini tanpa mode test khusus yang hanya aktif di lingkungan lokal. Lihat [persyaratan hostname Cloudflare](https://developers.cloudflare.com/turnstile/additional-configuration/hostname-management/) dan [perilaku test keys](https://developers.cloudflare.com/turnstile/troubleshooting/testing/).

## Detail Produk

Halaman detail menampilkan:

- Gambar produk.
- Nama dan merek.
- Kategori.
- Status produk baru.
- Persentase diskon.
- Harga normal dan harga diskon.
- Rating dan jumlah ulasan.
- Jumlah terjual.
- Pilihan ukuran.
- Deskripsi produk.
- Material.
- Teknologi.
- Tipe lapangan.
- Berat.
- Club atau tim.
- Musim.
- Warna.
- Ulasan pelanggan.
- Tombol wishlist.
- Tombol keranjang.
- Tombol tambah ke keranjang.

## Checkout dan Pengiriman

Pengguna mengisi:

- Nomor telepon penerima.
- Alamat lengkap.
- Kota.
- Kode pos.
- Provinsi.
- Catatan pesanan, opsional.
- Pilihan kurir.
- Metode pembayaran.
- Ringkasan subtotal.
- Ongkos kirim.
- Total pembayaran.

## Pembayaran Midtrans

Metode pembayaran online menggunakan Midtrans Snap Sandbox. Metode yang tersedia melalui Snap meliputi:

- Virtual Account BCA.
- Virtual Account BNI.
- Virtual Account BRI.
- Mandiri Bill.
- Permata Virtual Account.
- GoPay.
- ShopeePay.
- QRIS.
- Kartu Kredit.
- Bayar di Tempat atau COD, jika dipilih.

Setelah pesanan dibuat, aplikasi membuka halaman pembayaran Midtrans melalui WebView. Aplikasi dapat memeriksa status pembayaran dan menyinkronkannya dengan backend. Status pesanan diperbarui melalui pengecekan API, webhook Midtrans, atau pembaruan manual.

Pembayaran membutuhkan kredensial Midtrans Sandbox/Production yang valid. Jika konfigurasi tidak tersedia atau gateway gagal, API mengembalikan kesalahan dan tidak menandai pembayaran berhasil secara lokal. Jangan menguji transaksi nyata tanpa memastikan mode Sandbox/Production dan URL webhook yang benar.

Order yang sudah lunas tidak dapat dibatalkan melalui aplikasi/admin sampai alur refund diterapkan. Order online yang belum lunas juga tidak dapat ditandai selesai oleh admin; pengecualian hanya untuk COD yang dibayar saat pengantaran.

Konfigurasi Midtrans berada pada:

```env
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_SIGNATURE_KEY=
MIDTRANS_IS_PRODUCTION=false
```

## Pesanan

Menu pesanan menampilkan:

- Nomor pesanan.
- Status pesanan.
- Tanggal pesanan.
- Jumlah item.
- Total pembayaran.
- Status pembayaran.
- Metode pembayaran.
- Detail kurir.
- Alamat pengiriman.
- Nomor resi.
- Item yang dipesan.
- Tombol pembatalan pesanan untuk pesanan dengan status menunggu atau diproses.

## Struktur Folder

```text
SPORT SHOP/
├── backend/                 # Aplikasi Laravel, REST API, webhook, dan panel admin
├── frontend/                # Aplikasi Android Kotlin + Jetpack Compose
├── android/                 # Sumber/struktur Android pendukung
├── app/                     # Sumber aplikasi pendukung
└── docs/                    # Dokumentasi proyek
```

## Teknologi

### Backend

- Laravel 12.
- PHP 8.2 atau lebih baru.
- SQLite untuk pengembangan lokal.
- Laravel Sanctum untuk autentikasi token API.
- Midtrans Snap Sandbox.
- Blade untuk panel admin web.

### Android

- Kotlin.
- Jetpack Compose dengan Material 3.
- Retrofit dan OkHttp.
- Gson converter.
- Navigation Compose.
- Lifecycle ViewModel dan StateFlow.
- Coil untuk pemuatan gambar.
- DataStore Preferences.
- Coroutines.
- WebView untuk pembayaran Midtrans.

## Design System Antarmuka

Antarmuka Android menggunakan tema bersama pada `frontend/app/src/main/java/com/example/sportshop/ui/theme/`: palet hijau hutan dan netral, skala tipografi, bentuk komponen, serta token spacing. Komponen navigasi atas dan empty state yang dipakai ulang berada di `ui/components/ShopComponents.kt`. Panel Laravel memakai token dan layout bersama agar halaman admin, autentikasi, dan pembayaran tetap konsisten.

## Cara Menjalankan Backend

Buka folder backend melalui terminal:

```powershell
cd "c:\Users\USER\SPORT SHOP\backend"
php artisan config:clear
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Untuk mengakses aplikasi dari ponsel tanpa kabel USB, jalankan tunnel ngrok pada komputer yang menjalankan backend:

```powershell
ngrok http 8000 --url https://dentist-unlovely-chatter.ngrok-free.dev
```

Pasang ngrok dan autentikasi secara lokal menggunakan authtoken dari dashboard ngrok (`ngrok config add-authtoken "<authtoken>"`). Jangan mengirim atau menyimpan authtoken di source code. Domain tersebut harus tetap sama dengan hostname Turnstile di `backend/.env`.

Backend web lokal tersedia di `http://127.0.0.1:8000`; endpoint API publik tersedia di `https://dentist-unlovely-chatter.ngrok-free.dev/api`. `APP_DEBUG` pada `backend/.env` harus tetap `false` saat tunnel publik digunakan.

## Cara Menjalankan Android

Buka folder frontend melalui terminal:

```powershell
cd "c:\Users\USER\SPORT SHOP\frontend"
.\gradlew.bat assembleDebug
```

APK hasil build berada di:

```text
frontend/app/build/outputs/apk/debug/app-debug.apk
```

Secara default aplikasi memakai API ngrok:

```text
https://dentist-unlovely-chatter.ngrok-free.dev/api/
```

Setelah menjalankan backend dan tunnel ngrok, build ulang APK satu kali dan pasang di ponsel. Setelah terpasang, ponsel dapat mengakses backend melalui internet tanpa kabel USB dan tidak harus berada di Wi-Fi yang sama. Komputer harus tetap menyala dengan backend dan ngrok berjalan.

Untuk memakai URL backend lain saat build, berikan Gradle property `-PsportShopApiBaseUrl=https://domain-anda/api/`. Mode IP lokal tetap bisa dipilih dengan URL `http://192.168.x.x:8000/api/`; pastikan backend menerima koneksi dari jaringan lokal.

## Build Status

Aplikasi Android telah berhasil dikompilasi dengan `assembleDebug`. Jalankan tes backend dari folder `backend` menggunakan `php artisan test`.
