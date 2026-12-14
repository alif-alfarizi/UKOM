# Audit Baseline SportShop

Tanggal pemeriksaan: 2026-12-01  
Status: snapshot sebelum perbaikan kode pada audit ini.

## Ruang lingkup dan arsitektur

- Aplikasi customer utama adalah Android Kotlin/Jetpack Compose; backend adalah Laravel 12 API; panel admin dan katalog web menggunakan Blade.
- Database lokal aktif menggunakan SQLite. Status migrasi yang diperiksa menunjukkan semua migrasi yang terdaftar sudah berjalan. Tidak ada perubahan database atau data yang dilakukan selama baseline.
- Pembayaran dikonfigurasi untuk Midtrans Sandbox. Nilai kredensial tidak disalin ke laporan.
- Saat diperiksa, backend `.env`, konfigurasi Android, `sportShopHostIp`, dan Wi-Fi semuanya menggunakan `192.168.40.120`; emulator menggunakan `10.0.2.2`. Periksa ulang setelah jaringan berubah.

## Kondisi yang tersedia

- API katalog memiliki endpoint produk umum, kategori, pencarian, produk unggulan, produk baru, dan produk diskon.
- Admin dapat mengaktifkan atau menonaktifkan Featured; tes `AdminWebTest` membuktikan perubahan langsung tercermin pada API Featured dan akun non-admin ditolak.
- Register menggunakan OTP; tes OTP, Google Sign-In, profil, keranjang/order, dan webhook Midtrans tersedia.
- Admin routes berada di balik middleware `admin`; route API customer yang memodifikasi data berada di balik `auth:sanctum`.
- Backend menghitung ulang harga dan ongkir dari data server, membatasi stok dalam transaksi, memeriksa kepemilikan order, serta memverifikasi signature dan jumlah webhook Midtrans.

## Temuan sebelum perubahan

### Prioritas tinggi

1. **Konfirmasi pembayaran lokal bukan pembayaran gateway.** Route pembayaran web menyediakan jalur lokal yang dapat menandai order lunas tanpa konfirmasi gateway. Jalur ini juga dikecualikan dari CSRF. Ini tidak sesuai dengan persyaratan transaksi Midtrans sungguhan dan perlu dihapus.
   - Rujukan: `backend/routes/web.php`, `backend/bootstrap/app.php`, `backend/app/Http/Controllers/Api/PaymentApiController.php`, `backend/app/Services/MidtransService.php`, `backend/resources/views/payment/snap-popup.blade.php`.
2. **Validasi TLS Midtrans dinonaktifkan.** Opsi cURL SDK mengizinkan koneksi tanpa validasi sertifikat dan hostname.
   - Rujukan: `backend/app/Services/MidtransService.php`.
3. **Pembatalan order yang sudah lunas belum memiliki alur refund.** Customer dan admin dapat membatalkan status order setelah pembayaran, sementara tidak ada fitur atau status refund yang terverifikasi. Perilaku stok dan status pembayaran juga tidak konsisten antar jalur pembatalan. Kebijakan kemudian dipilih: blokir pembatalan order lunas sampai alur refund tersedia.
   - Rujukan: `backend/app/Services/OrderService.php`, `backend/app/Http/Controllers/Admin/AdminOrderController.php`, `backend/app/Http/Controllers/Admin/AdminPaymentController.php`.
4. **Webhook tidak menolak konfigurasi secret yang kosong.** Jika kedua sumber kunci signature kosong, endpoint berpotensi menghitung signature tanpa secret.
   - Rujukan: `backend/app/Http/Controllers/Api/MidtransWebhookController.php`, `backend/config/midtrans.php`, `backend/routes/api.php`.

### Prioritas menengah / perlu keputusan atau konfigurasi

- Pemulihan password melalui OTP email ditambahkan; Turnstile melindungi API autentikasi Android, sedangkan CAPTCHA admin website telah dihapus atas permintaan pengguna.
- Belum ditemukan modul retur/refund maupun audit log tindakan admin.
- Login API dan login admin kini menerapkan throttle; endpoint registrasi, OTP, dan Google login juga tetap dibatasi.
- Konfigurasi mailer contoh menggunakan `log`; pengiriman OTP sungguhan memerlukan SMTP.
- Data contoh katalog merujuk ke direktori gambar lokal yang tidak tersedia pada baseline. Foto tidak diganti karena instruksi melarang mengubah data/foto produk.
- SQLite adalah database yang berjalan; permintaan yang menyebut MySQL tidak cukup menjadi alasan untuk mengganti database atau memindahkan data.

## Hasil validasi baseline

- `php artisan test`: **54 lulus, 1 gagal** (247 assertions). Kegagalan `CatalogApiTest::seeded_footwear_catalog_has_five_categories_and_is_idempotent` disebabkan gambar katalog yang dirujuk seeder tidak ditemukan di `backend/public/images/products/catalog/`.
- `php artisan migrate:status`: seluruh migrasi terdaftar berstatus `Ran`.
- `php artisan route:list --except-vendor`: 84 route terdaftar.
- `npm run build` di backend: tidak berjalan karena dependency lokal `vite` tidak tersedia; tidak ada dependency yang dipasang selama baseline.
- `:app:assembleDebug`: berhasil (37 task, 9 dieksekusi).

## Batas audit

Baseline ini adalah pemeriksaan kode, route, skema, dan tes otomatis; bukan pengujian pembayaran nyata atau uji end-to-end di perangkat. Pengujian gateway memerlukan konfigurasi Sandbox yang sah dan koneksi ke Midtrans. Nilai kredensial tidak dicantumkan.

## Tindak lanjut audit: pembayaran Midtrans

- Dihapus jalur pembayaran lokal yang bisa mengubah status order tanpa hasil dari gateway; route terkait dan halaman pemilihan pembayaran lokal juga dihapus.
- Kegagalan pembuatan atau pengecekan transaksi kini menghasilkan respons error yang jelas, bukan status lokal berbentuk sukses. Detail exception provider tidak dikirim ke aplikasi.
- Validasi sertifikat dan hostname TLS pada cURL Midtrans diaktifkan.
- Database dan data transaksi tidak diubah. Route pembayaran lokal tidak lagi terdaftar.
- Login API dan login admin kini dibatasi percobaannya; akun nonaktif tidak dapat membuat sesi login baru.
- Pengujian regresi setelah perubahan: 70 lulus, 1 gagal (kegagalan katalog yang sama karena asset gambar tidak tersedia). Tes khusus Midtrans lulus setelah penambahan cakupan validasi konfigurasi, kegagalan gateway, webhook tanpa secret, respons status, late settlement, dan TLS.
- Tes tambahan admin/login juga mengonfirmasi pembatasan percobaan dan pemblokiran akun admin nonaktif.
- Android `:app:assembleDebug` setelah perubahan UI pembatalan order berhasil.
- Endpoint `payment/snap-popup` tidak lagi terdaftar. Pengujian pembayaran gateway nyata tidak dilakukan.
- Pembayaran sungguhan belum diuji end-to-end; membutuhkan kunci Sandbox yang valid dan notifikasi webhook yang dapat dijangkau.

## Tindak lanjut audit: Cloudflare Turnstile

- Turnstile diverifikasi server-side melalui Cloudflare Siteverify. Backend memeriksa keberhasilan, action, dan hostname; token invalid/kedaluwarsa ditolak dan gangguan provider dilaporkan sebagai layanan tidak tersedia.
- Endpoint `GET /api/captcha/config` hanya mengirim Site Key serta hostname. Secret Key tidak dikirim ke aplikasi.
- Android memuat widget pada login, Google Sign-In, pendaftaran, dan permintaan reset password, lalu mengirim token sekali pakai bersama permintaan autentikasi. Login website admin tidak memakai widget dan tetap memiliki pembatasan percobaan.
- Autentikasi tidak dapat dipakai sebelum Turnstile dikonfigurasi. Untuk perangkat LAN, gunakan Cloudflare test keys atau hostname publik yang terdaftar; jangan mengirim Secret Key melalui chat atau menyimpannya di source control.
- README diperbarui dengan langkah konfigurasi, dan kredensial pengujian tidak lagi dicantumkan di README.
- Login admin website kini tidak bergantung pada CAPTCHA; perlindungan percobaan login tetap aktif.
- Android `:app:assembleDebug` berhasil. Verifikasi interaktif Turnstile dan Google Sign-In belum dilakukan secara langsung di perangkat.
- Database dan data produk tidak diubah.

## Tindak lanjut audit: pemulihan password

- Halaman login Android memiliki tautan **Lupa password?** menuju form permintaan kode dan pengubahan password.
- Backend mengirim OTP enam digit hanya ke email yang terdaftar dan aktif. Respons permintaan tetap sama untuk email yang ada maupun tidak; kode di-hash, berlaku 10 menit, maksimal lima percobaan, dan permintaan dibatasi.
- Permintaan OTP reset memerlukan Turnstile action `password_reset`. Verifikasi OTP yang sukses mengubah password dan mencabut seluruh token API lama. Tidak diperlukan migration baru.
- Tes pemulihan password, OTP registrasi, Google Sign-In, Turnstile, dan admin lulus. Suite Laravel: **83 lulus, 1 gagal** (383 assertions); kegagalan tetap pada file gambar katalog seeded `nike-air-zoom-pegasus-runner.jpg` yang tidak tersedia dan sudah gagal sejak baseline.
- Build Android `:app:assembleDebug` berhasil tanpa error.
- Pengiriman email nyata bergantung pada konfigurasi SMTP; uji live tidak dilakukan.
