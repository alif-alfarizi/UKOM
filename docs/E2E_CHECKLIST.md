# CHECKLIST PENGUJIAN END-TO-END (E2E) - SPORTSHOP

Dokumen ini memvalidasi seluruh alur belanja dan pembayaran dari Android Jetpack Compose hingga Backend Laravel 12 & Database.

---

## 1. AUTENTIKASI & PROFIL PENGGUNA
- [ ] **Registrasi Akun Baru**: Pengguna mendaftar dengan nama, email unik, telepon, dan password -> token Sanctum diterbitkan, user tersimpan di DB.
- [ ] **Login Pelanggan**: Pengguna login dengan email/password -> menerima token Bearer, disimpan terenkripsi di `TokenManager`.
- [ ] **Profil Saya (`/api/me`)**: Menampilkan nama, email, jumlah pesanan, dan wishlist riil dari database.
- [ ] **Logout**: Menghapus token di database dan membersihkan local session di Android.
- [ ] **Penanganan 401 Unauthorized**: Jika token tidak valid / kedaluwarsa, interceptor OkHttp otomatis mengarahkan ke layar login.

---

## 2. KATALOG PRODUK & KATEGORI
- [ ] **Beranda**: Memuat kategori riil, produk unggulan (featured), produk baru (new arrivals), dan diskon (on-sale) via REST API.
- [ ] **Daftar Produk**: Menampilkan daftar produk dengan paginasi (infinite scroll / load more), pencarian real-time (debounce 400ms), filter kategori, dan sorting harga/rating.
- [ ] **Detail Produk**: Menampilkan galeri foto, deskripsi, pemilihan varian (ukuran & warna) dengan stok riil dari database.

---

## 3. KERANJANG BELANJA (CART)
- [ ] **Tambah ke Keranjang**: Menyimpan produk + varian ke tabel `cart_items` di server. Validasi stok mencegah penambahan melebihi stok yang ada.
- [ ] **Ubah Kuantitas**: Menambah atau mengurangi jumlah kuantitas -> server menghitung ulang subtotal.
- [ ] **Hapus Item & Kosongkan Keranjang**: Menghapus item dari keranjang atau mengosongkan seluruh keranjang.

---

## 4. BUKU ALAMAT & ONGKOS KIRIM
- [ ] **CRUD Alamat Pengiriman**: Pengguna dapat melihat daftar alamat, menambah alamat baru, menetapkan alamat default, dan menghapus alamat.
- [ ] **Pilihan Kurir & Tarif**: Mengambil daftar tarif kurir (JNE, J&T, SiCepat, GrabExpress) dari tabel `shipping_rates`.
- [ ] **Perhitungan Ongkir Dinamis**: Ongkos kirim dihitung berdasarkan berat total barang (gram/kg).

---

## 5. CHECKOUT & MANAJEMEN PESANAN
- [ ] **Pencegahan Manipulasi Harga (Server-Side Pricing)**: Total tagihan, harga barang, dan ongkos kirim dihitung di backend, BUKAN dari payload client.
- [ ] **Pengurangan Stok Otomatis**: Saat order dibuat, stok produk/varian dikurangi seketika menggunakan DB Transaction dengan `lockForUpdate`.
- [ ] **Pengosongan Keranjang**: Keranjang belanja user otomatis dikosongkan setelah checkout berhasil.
- [ ] **Nomor Order Unik**: Format order number `SPT-YYYYMMDD-XXX`.
- [ ] **Pencegahan Akses Ilegal (Anti-IDOR)**: Pengguna A tidak dapat melihat, membatalkan, atau membayar pesanan milik Pengguna B (HTTP 404).

---

## 6. INTEGRASI PEMBAYARAN MIDTRANS SNAP
- [ ] **Generate Snap Token**: Endpoint `POST /api/orders/{id}/payment` mengembalikan Snap Token & Snap Redirect URL dari Midtrans Sandbox.
- [ ] **WebView Midtrans di Android**:
  - Halaman Midtrans Snap terbuka di WebView.
  - Memilih metode pembayaran di Sandbox (BCA VA, Mandiri Bill, QRIS, GoPay, Indomaret, dll.).
  - Pengguna menyelesaikan simulator pembayaran di Sandbox.
- [ ] **Callback & Status Polling**:
  - Saat callback `/payment/finish` terdeteksi atau WebView ditutup, aplikasi melakukan polling `GET /api/orders/{id}` ke backend.
  - Tidak ada manipulasi status "LUNAS" di client; status hanya berubah jika webhook / backend telah mengonfirmasi.
- [ ] **Metode COD**:
  - Pesanan dengan metode COD tidak memanggil Midtrans Snap.
  - Status langsung tercatat `MENUNGGU PEMBAYARAN DI TEMPAT`.

---

## 7. WEBHOOK NOTIFIKASI MIDTRANS
- [ ] **Verifikasi Signature SHA-512**: Signature `sha512(order_id + status_code + gross_amount + server_key)` divalidasi ketat. Webhook dengan signature palsu ditolak (HTTP 403) dan dicatat di `payment_logs`.
- [ ] **Pembaruan Status Idempoten**:
  - Transaksi `settlement` / `capture` memperbarui `payment_status` menjadi `LUNAS` dan status order menjadi `processing`.
  - Notifikasi berulang tidak menduplikasi pembaruan status.
- [ ] **Pembatalan / Kedaluwarsa Transaksi**:
  - Status `expire` atau `cancel` mengubah `payment_status` menjadi `KEDALUWARSA` / `DIBATALKAN`.
  - Stok produk otomatis dikembalikan ke inventaris.

---

## 8. INTEGRASI ADMIN PANEL BLADE
- [ ] **Sinkronisasi Database yang Sama**: Admin panel membaca database yang sama dengan REST API.
- [ ] **Detail Pembayaran di Admin**:
  - Admin dapat melihat status pembayaran (`LUNAS`, `MENUNGGU PEMBAYARAN`, `MENUNGGU PEMBAYARAN DI TEMPAT`).
  - Menampilkan `midtrans_order_id`, `midtrans_transaction_id`, jenis pembayaran, dan tanggal pembayaran.
- [ ] **Update Status & Resi Pengiriman**: Admin dapat memperbarui status pesanan (`shipped`, `delivered`) dan memasukkan nomor resi pengiriman.
