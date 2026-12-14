# KONTRAK REST API - SPORTSHOP

Standar format API:
- Format data: JSON
- Format penamaan atribut: `snake_case`
- Format mata uang: `Integer` (Rupiah utuh tanpa desimal, contoh: `150000`)
- Format tanggal / waktu: ISO-8601 (`YYYY-MM-DDTHH:mm:ss+07:00`, timezone `Asia/Jakarta`)
- Format error validasi (422 Unprocessable Entity):
  ```json
  {
    "message": "Pesan ringkas kesalahan validasi",
    "errors": {
      "field_name": [
        "Pesan kesalahan spesifik pada field"
      ]
    }
  }
  ```
- Format autentikasi: `Bearer {token}` (Laravel Sanctum Personal Access Token)

---

## 1. AUTHENTICATION & PROFILE

### 1.1 Registrasi Pelanggan Baru
- **Method / Path:** `POST /api/register`
- **Auth:** Publik
- **Headers:** `Accept: application/json`, `Content-Type: application/json`
- **Request Body:**
  ```json
  {
    "name": "Sheva Ananta",
    "email": "sheva@sportshop.test",
    "password": "Customer123!",
    "password_confirmation": "Customer123!",
    "phone": "081298765432"
  }
  ```
- **Response 201 Created:**
  ```json
  {
    "message": "Pendaftaran berhasil!",
    "user": {
      "id": 1,
      "name": "Sheva Ananta",
      "email": "sheva@sportshop.test",
      "phone": "081298765432",
      "role": "USER",
      "avatar": null,
      "avatar_url": null,
      "orders_count": 0,
      "wishlist_count": 0,
      "created_at": "2026-11-09T08:00:00+07:00"
    },
    "token": "1|sanctum_plain_text_token_string"
  }
  ```
- **Response 422 Unprocessable Entity:**
  ```json
  {
    "message": "Email sudah terdaftar.",
    "errors": {
      "email": ["Email sudah digunakan."]
    }
  }
  ```

### 1.2 Login Pelanggan / Admin
- **Method / Path:** `POST /api/login`
- **Auth:** Publik
- **Request Body:**
  ```json
  {
    "email": "sheva@sportshop.test",
    "password": "Customer123!"
  }
  ```
  *(Catatan: Field `email` juga mendukung username)*
- **Response 200 OK:**
  ```json
  {
    "message": "Selamat datang, Sheva Ananta!",
    "user": {
      "id": 1,
      "name": "Sheva Ananta",
      "email": "sheva@sportshop.test",
      "phone": "081298765432",
      "role": "USER",
      "avatar": null,
      "avatar_url": null,
      "orders_count": 3,
      "wishlist_count": 2
    },
    "token": "2|sanctum_plain_text_token_string"
  }
  ```
- **Response 401 Unauthorized:**
  ```json
  {
    "message": "Username/email atau password salah. Silakan periksa kembali kredensial Anda."
  }
  ```

### 1.3 Logout
- **Method / Path:** `POST /api/logout`
- **Auth:** `Bearer Token`
- **Response 200 OK:**
  ```json
  {
    "message": "Berhasil logout."
  }
  ```

### 1.4 Get Profile Pelanggan (Me)
- **Method / Path:** `GET /api/me` atau `GET /api/profile`
- **Auth:** `Bearer Token`
- **Response 200 OK:**
  ```json
  {
    "id": 1,
    "name": "Sheva Ananta",
    "email": "sheva@sportshop.test",
    "phone": "081298765432",
    "role": "USER",
    "avatar": null,
    "avatar_url": null,
    "orders_count": 3,
    "wishlist_count": 2,
    "created_at": "2026-11-09T08:00:00+07:00"
  }
  ```

### 1.5 Update Profile Pelanggan
- **Method / Path:** `PUT /api/profile`
- **Auth:** `Bearer Token`
- **Request Body:**
  ```json
  {
    "name": "Sheva Ananta Pratama",
    "phone": "081299998888",
    "avatar": null
  }
  ```
- **Response 200 OK:**
  ```json
  {
    "message": "Profil berhasil diperbarui.",
    "user": {
      "id": 1,
      "name": "Sheva Ananta Pratama",
      "email": "sheva@sportshop.test",
      "phone": "081299998888",
      "role": "USER"
    }
  }
  ```

---

## 2. KATALOG PRODUK & KATEGORI (PUBLIK)

### 2.1 Daftar Kategori
- **Method / Path:** `GET /api/categories`
- **Auth:** Publik
- **Response 200 OK:**
  ```json
  [
    {
      "id": 1,
      "name": "Sepatu",
      "slug": "sepatu",
      "icon": "shoe",
      "image_url": "http://10.0.2.2:8000/storage/categories/sepatu.jpg",
      "products_count": 12
    },
    {
      "id": 2,
      "name": "Jersey",
      "slug": "jersey",
      "icon": "shirt",
      "image_url": "http://10.0.2.2:8000/storage/categories/jersey.jpg",
      "products_count": 8
    }
  ]
  ```

### 2.2 Daftar Produk (Filter, Search, Sort, Paginasi)
- **Method / Path:** `GET /api/products`
- **Query Params:**
  - `page` (default: 1)
  - `per_page` (default: 12)
  - `category_id` (opsional)
  - `brand` (opsional)
  - `min_price` (opsional, integer)
  - `max_price` (opsional, integer)
  - `sort`: `default`, `price_asc`, `price_desc`, `rating`, `newest`
  - `q`: string pencarian (nama / brand / deskripsi)
  - `field_type`: filter tipe lapangan / olahraga
- **Response 200 OK:**
  ```json
  {
    "data": [
      {
        "id": 1,
        "name": "Nike Mercurial Superfly 9",
        "slug": "nike-mercurial-superfly-9",
        "brand": "Nike",
        "category_id": 1,
        "category_name": "Sepatu",
        "price": 2899000,
        "sale_price": 2599000,
        "final_price": 2599000,
        "stock": 15,
        "weight_gram": 650,
        "image_url": "http://10.0.2.2:8000/storage/products/nike1.jpg",
        "rating": 4.8,
        "reviews_count": 14,
        "sold_count": 42,
        "is_featured": true,
        "is_new": true,
        "sizes": ["39", "40", "41", "42", "43"],
        "colors": "Merah / Hitam"
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 2,
      "per_page": 12,
      "total": 24
    }
  }
  ```

### 2.3 Endpoint Kurasi Produk (Home Screen)
- `GET /api/products/featured` (Produk unggulan)
- `GET /api/products/new-arrivals` (Produk terbaru)
- `GET /api/products/on-sale` (Produk diskon)

### 2.4 Detail Produk
- **Method / Path:** `GET /api/products/{id_or_slug}`
- **Auth:** Publik
- **Response 200 OK:**
  ```json
  {
    "data": {
      "id": 1,
      "name": "Nike Mercurial Superfly 9",
      "slug": "nike-mercurial-superfly-9",
      "description": "Sepatu sepakbola dengan traksi optimal dan teknologi Zoom Air.",
      "brand": "Nike",
      "category_id": 1,
      "category_name": "Sepatu",
      "price": 2899000,
      "sale_price": 2599000,
      "final_price": 2599000,
      "stock": 15,
      "weight_gram": 650,
      "image_url": "http://10.0.2.2:8000/storage/products/nike1.jpg",
      "rating": 4.8,
      "reviews_count": 14,
      "sold_count": 42,
      "sizes": ["39", "40", "41", "42", "43"],
      "colors": "Merah / Hitam",
      "images": [
        {
          "id": 1,
          "image_url": "http://10.0.2.2:8000/storage/products/nike1.jpg",
          "is_primary": true
        }
      ],
      "variants": [
        {
          "id": 1,
          "size": "40",
          "color": "Merah",
          "stock": 5,
          "price_override": null
        },
        {
          "id": 2,
          "size": "41",
          "color": "Merah",
          "stock": 10,
          "price_override": null
        }
      ]
    }
  }
  ```

---

## 3. KERANJANG BELANJA (CART)

Semua endpoint keranjang membutuhkan header `Authorization: Bearer {token}`. Perhitungan subtotal dan jumlah item dilakukan oleh server.

### 3.1 Dapatkan Isi Keranjang
- **Method / Path:** `GET /api/cart`
- **Response 200 OK:**
  ```json
  {
    "data": [
      {
        "id": 10,
        "product_id": 1,
        "product_variant_id": 1,
        "name": "Nike Mercurial Superfly 9",
        "brand": "Nike",
        "image_url": "http://10.0.2.2:8000/storage/products/nike1.jpg",
        "size": "40",
        "color": "Merah",
        "price": 2599000,
        "quantity": 2,
        "subtotal": 5198000,
        "stock": 5,
        "weight_gram": 650
      }
    ],
    "subtotal": 5198000,
    "count": 2,
    "total_weight_gram": 1300
  }
  ```

### 3.2 Tambah Item ke Keranjang
- **Method / Path:** `POST /api/cart`
- **Request Body:**
  ```json
  {
    "product_id": 1,
    "product_variant_id": 1,
    "quantity": 1,
    "size": "40",
    "color": "Merah"
  }
  ```
- **Response 200 OK:** Mengembalikan format cart lengkap seperti pada 3.1.
- **Response 422 Unprocessable Entity:** Jika stok tidak mencukupi.

### 3.3 Ubah Kuantitas Item
- **Method / Path:** `PUT /api/cart/{id}`
- **Request Body:**
  ```json
  {
    "quantity": 3
  }
  ```
- **Response 200 OK:** Mengembalikan struktur cart terbaru. Jika `quantity <= 0`, item dihapus.

### 3.4 Hapus Item dari Keranjang
- **Method / Path:** `DELETE /api/cart/{id}`
- **Response 200 OK:** Mengembalikan struktur cart terbaru.

### 3.5 Kosongkan Keranjang
- **Method / Path:** `DELETE /api/cart`
- **Response 200 OK:**
  ```json
  {
    "message": "Keranjang berhasil dikosongkan."
  }
  ```

---

## 4. BUKU ALAMAT PENGIRIMAN (ADDRESSES)

### 4.1 Daftar Alamat Pengguna
- **Method / Path:** `GET /api/addresses`
- **Auth:** `Bearer Token`
- **Response 200 OK:**
  ```json
  [
    {
      "id": 1,
      "label": "Rumah",
      "recipient_name": "Sheva Ananta",
      "phone": "081298765432",
      "address": "Jl. Melati No. 45, RT 02/RW 03",
      "city": "Jakarta Selatan",
      "province": "DKI Jakarta",
      "postal_code": "12340",
      "is_default": true
    }
  ]
  ```

### 4.2 Tambah Alamat Baru
- **Method / Path:** `POST /api/addresses`
- **Auth:** `Bearer Token`
- **Request Body:**
  ```json
  {
    "label": "Kantor",
    "recipient_name": "Sheva Ananta",
    "phone": "081298765432",
    "address": "Gedung Cyber 2 Lt. 10, Jl. HR Rasuna Said",
    "city": "Jakarta Selatan",
    "province": "DKI Jakarta",
    "postal_code": "12950",
    "is_default": false
  }
  ```
- **Response 201 Created:** Mengembalikan objek alamat yang tersimpan.

### 4.3 Update Alamat
- **Method / Path:** `PUT /api/addresses/{id}`
- **Auth:** `Bearer Token`

### 4.4 Hapus Alamat
- **Method / Path:** `DELETE /api/addresses/{id}`
- **Auth:** `Bearer Token`
- **Response 200 OK:** `{"message": "Alamat berhasil dihapus."}`

### 4.5 Set Alamat Default
- **Method / Path:** `PUT /api/addresses/{id}/default`
- **Auth:** `Bearer Token`
- **Response 200 OK:** `{"message": "Alamat utama berhasil diperbarui."}`

---

## 5. ONGKOS KIRIM & TARIF LOGISTIK

### 5.1 Daftar Tarif Kurir Aktif
- **Method / Path:** `GET /api/shipping/rates`
- **Auth:** Publik / Bearer Token
- **Response 200 OK:**
  ```json
  [
    {
      "id": 1,
      "courier": "JNE",
      "service": "Regular",
      "name": "JNE Regular",
      "base_cost": 15000,
      "cost_per_kg": 10000,
      "etd_days": "1-2 Hari Kerja",
      "is_active": true
    },
    {
      "id": 2,
      "courier": "J&T",
      "service": "Express",
      "name": "J&T Express",
      "base_cost": 18000,
      "cost_per_kg": 11000,
      "etd_days": "1-3 Hari Kerja",
      "is_active": true
    },
    {
      "id": 3,
      "courier": "SiCepat",
      "service": "BEST",
      "name": "SiCepat BEST",
      "base_cost": 22000,
      "cost_per_kg": 12000,
      "etd_days": "Besok Sampai",
      "is_active": true
    },
    {
      "id": 4,
      "courier": "GrabExpress",
      "service": "Instant",
      "name": "GrabExpress Instant",
      "base_cost": 30000,
      "cost_per_kg": 15000,
      "etd_days": "3 Jam Tiba",
      "is_active": true
    }
  ]
  ```

### 5.2 Hitung Biaya Pengiriman Dinamis
- **Method / Path:** `POST /api/shipping/calculate`
- **Request Body:**
  ```json
  {
    "courier": "JNE",
    "service": "Regular",
    "weight_gram": 1300
  }
  ```
- **Response 200 OK:**
  ```json
  {
    "courier": "JNE",
    "service": "Regular",
    "weight_gram": 1300,
    "weight_kg": 2,
    "shipping_cost": 25000,
    "etd_days": "1-2 Hari Kerja"
  }
  ```

---

## 6. PESANAN (ORDERS)

Semua harga produk, subtotal barang, ongkos kirim, dan total tagihan dikalkulasi secara terpusat oleh server di database (`OrderService`).

### 6.1 Buat Pesanan Baru (Checkout)
- **Method / Path:** `POST /api/orders` atau `POST /api/order`
- **Auth:** `Bearer Token`
- **Request Body (Checkout dari Keranjang):**
  ```json
  {
    "shipping_name": "Sheva Ananta",
    "phone": "081298765432",
    "address": "Jl. Melati No. 45",
    "city": "Jakarta Selatan",
    "province": "DKI Jakarta",
    "postal_code": "12340",
    "courier": "JNE Regular",
    "payment_method": "online",
    "notes": "Titipkan di pos satpam jika tidak ada orang"
  }
  ```
  *(Catatan: `payment_method` bernilai `online` untuk Midtrans Snap, atau `cod` untuk bayar di tempat. Request juga mendukung `direct_item` untuk mode Beli Sekarang).*
- **Response 201 Created:**
  ```json
  {
    "data": {
      "id": 101,
      "order_number": "SPT-20261109-001",
      "status": "pending",
      "payment_method": "online",
      "payment_status": "MENUNGGU PEMBAYARAN",
      "subtotal": 5198000,
      "shipping_cost": 15000,
      "total": 5213000,
      "courier": "JNE Regular",
      "tracking_number": null,
      "shipping_name": "Sheva Ananta",
      "shipping_phone": "081298765432",
      "shipping_address": "Jl. Melati No. 45",
      "shipping_city": "Jakarta Selatan",
      "shipping_province": "DKI Jakarta",
      "shipping_postal": "12340",
      "notes": "Titipkan di pos satpam",
      "created_at": "2026-11-09T10:15:30+07:00",
      "items": [
        {
          "id": 201,
          "order_id": 101,
          "product_id": 1,
          "product_variant_id": 1,
          "product_name": "Nike Mercurial Superfly 9",
          "image_url": "http://10.0.2.2:8000/storage/products/nike1.jpg",
          "size": "40",
          "color": "Merah",
          "price": 2599000,
          "quantity": 2,
          "subtotal": 5198000
        }
      ]
    }
  }
  ```

### 6.2 Riwayat Pesanan
- **Method / Path:** `GET /api/orders` atau `GET /api/order/history`
- **Auth:** `Bearer Token`
- **Query Params:** `page` (default: 1), `status` (opsional)
- **Response 200 OK:**
  ```json
  {
    "data": [
      {
        "id": 101,
        "order_number": "SPT-20261109-001",
        "status": "pending",
        "payment_method": "online",
        "payment_status": "MENUNGGU PEMBAYARAN",
        "total": 5213000,
        "courier": "JNE Regular",
        "tracking_number": null,
        "created_at": "2026-11-09T10:15:30+07:00",
        "items": [...]
      }
    ],
    "meta": {
      "current_page": 1,
      "last_page": 1,
      "per_page": 10,
      "total": 1
    }
  }
  ```

### 6.3 Detail Pesanan
- **Method / Path:** `GET /api/orders/{id}` atau `GET /api/order/{id}`
- **Auth:** `Bearer Token` (Hanya boleh diakses oleh pemilik pesanan / anti IDOR)
- **Response 200 OK:** Mengembalikan detail order lengkap beserta relasi `items`.
- **Response 404 Not Found:** Jika pesanan tidak ditemukan atau milik user lain.

### 6.4 Batalkan Pesanan
- **Method / Path:** `PUT /api/orders/{id}/cancel` atau `PUT /api/order/{id}/cancel`
- **Auth:** `Bearer Token`
- **Kondisi:** Hanya pesanan berstatus `pending` yang dapat dibatalkan. Stok barang akan dikembalikan ke database secara otomatis.
- **Response 200 OK:**
  ```json
  {
    "message": "Pesanan berhasil dibatalkan."
  }
  ```

---

## 7. PEMBAYARAN MIDTRANS SNAP & WEBHOOK

### 7.1 Generate Snap Token & Redirect URL
- **Method / Path:** `POST /api/orders/{id}/payment`
- **Auth:** `Bearer Token`
- **Aturan Keamanan:**
  - Order harus berstatus `pending` dan milik pengguna yang sedang terautentikasi (IDOR protected).
  - Pesanan COD ditolak dengan status 422.
  - Pesanan yang sudah LUNAS ditolak dengan status 422.
  - Jika Snap token sebelumnya masih valid (< 24 jam), gunakan kembali token tersebut.
- **Response 200 OK:**
  ```json
  {
    "order_id": 101,
    "order_number": "SPT-20261109-001",
    "snap_token": "75c3db47-3801-4475-b384-5f899e95fcae",
    "redirect_url": "https://app.sandbox.midtrans.com/snap/v2/vtweb/75c3db47-3801-4475-b384-5f899e95fcae",
    "client_key": "SB-Mid-client-xxxxxxxx",
    "expires_at": "2026-11-10T10:15:30+07:00"
  }
  ```

### 7.2 Webhook Notifikasi Pembayaran (Midtrans Notification)
- **Method / Path:** `POST /api/midtrans/notification`
- **Auth:** Publik (Diverifikasi melalui SHA-512 Signature Key)
- **Algoritma Verifikasi Signature:**
  ```text
  signature_key == sha512(order_id + status_code + gross_amount + MIDTRANS_SERVER_KEY)
  ```
- **Payload dari Midtrans (Contoh):**
  ```json
  {
    "transaction_time": "2026-11-09 10:20:00",
    "transaction_status": "settlement",
    "transaction_id": "93b5a770-4e36-4c3e-8fa9-93ef16e0fbb1",
    "status_message": "midtrans payment notification",
    "status_code": "200",
    "signature_key": "abc123456789...",
    "payment_type": "bank_transfer",
    "order_id": "SPT-20261109-001",
    "gross_amount": "5213000.00",
    "fraud_status": "accept"
  }
  ```
- **Pemetaan Status:**
  - `settlement` atau `capture` (fraud_status: `accept`) ➔ `payment_status`: **LUNAS**, `status`: **processing**, `paid_at`: `now()`.
  - `pending` ➔ `payment_status`: **MENUNGGU PEMBAYARAN**, `status`: **pending**.
  - `deny`, `failure` ➔ `payment_status`: **GAGAL**, `status`: **pending**.
  - `expire` ➔ `payment_status`: **KEDALUWARSA**, `status`: **cancelled** (stok dikembalikan).
  - `cancel` ➔ `payment_status`: **DIBATALKAN**, `status`: **cancelled** (stok dikembalikan).
- **Idempotensi:** Jika status pesanan sudah **LUNAS**, notifikasi berulang tidak akan mengubah data atau memproses ganda.
- **Response 200 OK:**
  ```json
  {
    "status": "success",
    "message": "Notification handled successfully"
  }
  ```
- **Response 403 Forbidden:** Jika verifikasi signature gagal.
