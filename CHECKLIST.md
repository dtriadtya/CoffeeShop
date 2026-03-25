# CHECKLIST — Coffee Shop POS Development

**Dibuat dari:** PRD v1.0, SCHEMA v1.0, API Contract v1.0  
**Tanggal:** 25 Maret 2026  
**Stack:** Laravel 11, MySQL 8.x, Midtrans Snap, Laravel Sanctum

---

## Phase 1: Project Setup & Foundation

### 1.1 Inisialisasi Proyek
- [x] Buat project Laravel baru
- [x] Setup konfigurasi database MySQL & Redis via docker-compose
- [x] Install dependencies: Sanctum, Midtrans SDK, UUID package, predis/predis (untuk Redis client)
- [x] Konfigurasi `.env` (DB MySQL, Midtrans keys, app timezone `Asia/Jakarta`)
- [x] Setup Redis di `.env` (Ubah `SESSION_DRIVER`, `CACHE_STORE`, dan `QUEUE_CONNECTION` menjadi `redis`)
- [x] Setup base API response helper (standard format: `success`, `message`, `data`, `errors`)
- [x] Setup API route prefix `/api/v1`

### 1.2 Database Migrations
- [x] Migration: `users` (UUID PK, name, username, password, role enum, is_active)
- [x] Migration: `categories` (UUID PK, name unique)
- [x] Migration: `products` (UUID PK, FK category_id, name, price BIGINT, image_url, stock, is_active, soft delete)
- [x] Migration: `tables` (UUID PK, name unique, capacity, description)
- [x] Migration: `promos` (UUID PK, name, type enum, value BIGINT, start_date, end_date, is_active, soft delete)
- [x] Migration: `shifts` (UUID PK, FK user_id, status enum, opening_cash, closing_cash, cash_difference, opened_at, closed_at)
- [x] Migration: `orders` (UUID PK, FK shift_id/user_id/table_id/promo_id, status enum, subtotal, discount_amount, total, midtrans fields, notes, paid_at)
- [x] Migration: `order_items` (UUID PK, FK order_id/product_id, product_name snapshot, unit_price snapshot, quantity, subtotal)
- [x] Migration: `payments` (UUID PK, FK order_id, midtrans fields, status enum, amount, payment_type, raw_notification JSON, paid_at)
- [x] Migration: `stock_movements` (UUID PK, FK product_id/user_id, type enum, quantity_change, stock_before, stock_after, reference_id, notes)
- [x] Jalankan semua migration dan verifikasi FK & constraint

### 1.3 Eloquent Models
- [ ] Model `User` — UUID trait, hidden password, role cast, relasi: shifts, orders, stockMovements
- [ ] Model `Category` — UUID trait, relasi: products
- [ ] Model `Product` — UUID trait, soft deletes, relasi: category, orderItems, stockMovements
- [ ] Model `Table` — UUID trait, relasi: orders
- [ ] Model `Promo` — UUID trait, soft deletes, scope aktif+dalam periode, relasi: orders
- [ ] Model `Shift` — UUID trait, relasi: user, orders
- [ ] Model `Order` — UUID trait, status cast, relasi: shift, user, table, promo, orderItems, payments
- [ ] Model `OrderItem` — UUID trait, relasi: order, product
- [ ] Model `Payment` — UUID trait, JSON cast raw_notification, relasi: order
- [ ] Model `StockMovement` — UUID trait, relasi: product, user

### 1.4 Seeder
- [ ] Seeder: Owner default (name, username, password hashed)
- [ ] Seeder: Beberapa kategori contoh (Kopi, Non-Kopi, Makanan, Snack)
- [ ] Seeder: Beberapa produk contoh dengan stok
- [ ] Seeder: Beberapa meja contoh
- [ ] Jalankan `php artisan db:seed` dan verifikasi data

---

## Phase 2: Authentication & Authorization

### 2.1 Auth Endpoints
- [ ] `POST /auth/login` — Validasi username+password, return Sanctum token + data user
- [ ] `POST /auth/logout` — Revoke current token
- [ ] `GET /auth/me` — Return profil user yang sedang login

### 2.2 Middleware
- [ ] Middleware: Session timeout 8 jam (BR-04) — cek last activity, invalidate jika expired
- [ ] Middleware: Role-based access (`owner`, `cashier`) — return 403 jika role tidak cocok
- [ ] Middleware: Cek `is_active` user — return 403 jika akun nonaktif
- [ ] Terapkan middleware pada route groups

### 2.3 Testing Auth
- [ ] Test: Login sukses owner & cashier → dapat token
- [ ] Test: Login gagal — password salah → 401
- [ ] Test: Login gagal — akun nonaktif → 403
- [ ] Test: Akses protected route tanpa token → 401
- [ ] Test: Cashier akses endpoint owner → 403
- [ ] Test: Logout → token invalid

---

## Phase 3: Fitur Owner — Data Master

### 3.1 Manajemen Kategori (CRUD)
- [ ] `GET /categories` — List + search filter
- [ ] `POST /categories` — Create, validasi nama unik
- [ ] `GET /categories/{id}` — Detail
- [ ] `PUT /categories/{id}` — Update, validasi nama unik (exclude self)
- [ ] `DELETE /categories/{id}` — Delete, blokir jika masih punya produk aktif (409)
- [ ] Test: CRUD kategori lengkap
- [ ] Test: Hapus kategori dengan produk → 409

### 3.2 Manajemen Produk (CRUD)
- [ ] `GET /products` — List + filter (search, category_id, is_active, in_stock) + pagination
- [ ] `POST /products` — Create, upload foto (`multipart/form-data`), validasi field wajib
- [ ] `GET /products/{id}` — Detail dengan relasi kategori
- [ ] `POST /products/{id}` (method spoofing PUT) — Update, ganti foto opsional
- [ ] `DELETE /products/{id}` — Soft delete
- [ ] Test: CRUD produk lengkap
- [ ] Test: Upload & ganti foto produk
- [ ] Test: Produk nonaktif tidak muncul untuk kasir (filter `is_active=true`)
- [ ] Test: Soft delete produk → tetap ada di DB, hidden dari list
- [ ] Test: Validasi harga positif, nama wajib

### 3.3 Manajemen Stok
- [ ] `GET /stock` — Daftar stok semua produk aktif + filter (search, category_id, low_stock)
- [ ] `POST /stock/{product_id}/adjust` — Penyesuaian manual (add/subtract) + catat di stock_movements
- [ ] `GET /stock/{product_id}/movements` — Riwayat stok + filter (tanggal, type) + pagination
- [ ] Test: Adjust stok manual → stok berubah + movement tercatat
- [ ] Test: Subtract melebihi stok → 400
- [ ] Test: Notes wajib diisi untuk manual adjust
- [ ] Test: Movement punya stock_before & stock_after yang benar

### 3.4 Manajemen Meja (CRUD)
- [ ] `GET /tables` — List semua meja
- [ ] `POST /tables` — Create, validasi nama unik
- [ ] `GET /tables/{id}` — Detail
- [ ] `PUT /tables/{id}` — Update
- [ ] `DELETE /tables/{id}` — Delete, blokir jika sedang dalam transaksi aktif (409)
- [ ] Test: CRUD meja lengkap
- [ ] Test: Hapus meja dengan orderan pending → 409

### 3.5 Manajemen User Cashier
- [ ] `GET /users` — List kasir
- [ ] `POST /users` — Buat akun kasir, username unik, password di-hash bcrypt
- [ ] `GET /users/{id}` — Detail kasir
- [ ] `PUT /users/{id}` — Update data kasir + reset password
- [ ] `PATCH /users/{id}/deactivate` — Nonaktifkan akun (bukan delete)
- [ ] Test: Buat akun → password ter-hash, bukan plain text
- [ ] Test: Username duplikat → 422
- [ ] Test: Nonaktifkan kasir → tidak bisa login
- [ ] Test: Riwayat transaksi tetap ada setelah nonaktif

### 3.6 Manajemen Promo & Diskon (CRUD)
- [ ] `GET /promos` — List promo + filter status
- [ ] `POST /promos` — Create (tipe percentage/fixed, periode, status)
- [ ] `GET /promos/{id}` — Detail
- [ ] `PUT /promos/{id}` — Update
- [ ] `DELETE /promos/{id}` — Soft delete
- [ ] Test: CRUD promo lengkap
- [ ] Test: Promo expired tidak muncul di kasir (filter aktif + dalam periode)
- [ ] Test: Promo nonaktif manual tidak muncul di kasir
- [ ] Test: Kalkulasi diskon percentage vs fixed pada transaksi

---

## Phase 4: Fitur Cashier — Operasional

### 4.1 Manajemen Shift
- [ ] `POST /shifts/open` — Buka shift, input modal kas, validasi tidak ada shift aktif (409)
- [ ] `GET /shifts/current` — Info shift aktif kasir saat ini
- [ ] `POST /shifts/close` — Tutup shift, input kas fisik, hitung selisih, ringkasan
- [ ] `GET /shifts/{id}/summary` — Ringkasan shift (total transaksi, total pendapatan, daftar transaksi)
- [ ] business logic: Hanya 1 shift aktif per kasir (BR-06)
- [ ] business logic: Shift closed tidak bisa dibuka lagi (BR-07)
- [ ] Test: Buka shift → status `open`, waktu & modal tercatat
- [ ] Test: Buka shift saat sudah punya shift active → 409
- [ ] Test: Tutup shift → selisih kas terhitung benar
- [ ] Test: Buat transaksi tanpa shift aktif → tolak (BR-05)

### 4.2 Buat Transaksi Baru
- [ ] `POST /orders` — Buat order (pilih meja, daftar items: product_id + quantity, notes opsional)
- [ ] Validasi: kasir harus punya shift aktif (BR-08)
- [ ] Validasi: hanya produk aktif + stok > 0 yang bisa dipilih (BR-15)
- [ ] Hitung subtotal & total otomatis
- [ ] Snapshot product_name & unit_price ke order_items
- [ ] `GET /orders/{id}` — Detail order + items
- [ ] `PUT /orders/{id}/items` — Update items (tambah/kurang/hapus) selama status `pending`
- [ ] BR-12: Blokir edit items setelah status `checkout`
- [ ] BR-13: Transaksi `paid` tidak bisa diubah
- [ ] Test: Buat order → subtotal & total benar
- [ ] Test: Buat order produk stok 0 → ditolak
- [ ] Test: Update items order pending → berhasil
- [ ] Test: Update items order checkout/paid → ditolak

### 4.3 Apply Promo ke Transaksi
- [ ] `POST /orders/{id}/apply-promo` — Terapkan promo (validasi aktif + dalam periode)
- [ ] `DELETE /orders/{id}/remove-promo` — Lepas promo, total kembali ke semula
- [ ] Hitung diskon: percentage → subtotal × (value/100), fixed → langsung kurangi
- [ ] BR-09: Total setelah diskon minimal Rp 0 (tidak boleh negatif)
- [ ] BR-10: Satu order hanya satu promo, harus lepas dulu sebelum ganti
- [ ] Test: Apply promo percentage → total terhitung benar
- [ ] Test: Apply promo fixed → total terhitung benar
- [ ] Test: Apply promo kedua tanpa lepas → ditolak
- [ ] Test: Diskon melebihi subtotal → total = Rp 0

### 4.4 Checkout & Pembayaran (Midtrans Snap)
- [ ] `POST /orders/{id}/checkout` — Inisiasi checkout, buat Snap token Midtrans, status → `checkout`
- [ ] `POST /webhooks/midtrans` — Terima & validasi webhook notification Midtrans
- [ ] Webhook handler: Verifikasi signature key
- [ ] Webhook handler: Status `settlement`/`capture` → order status `paid`, kurangi stok (BR-14), catat stock_movement
- [ ] Webhook handler: Status `deny`/`cancel`/`expire` → order status `cancelled`
- [ ] Update data payment (payment_type, midtrans_transaction_id, raw_notification, paid_at)
- [ ] Update order: payment_method, midtrans_transaction_id, paid_at
- [ ] `GET /orders/{id}/receipt` — Struk digital setelah paid
- [ ] BR-11: Status hanya bisa berubah via webhook, bukan manual
- [ ] Test: Checkout → Snap token didapat, status → `checkout`
- [ ] Test: Webhook settlement → status `paid`, stok berkurang
- [ ] Test: Webhook cancel → status `cancelled`, stok tidak berubah
- [ ] Test: Stok berkurang tepat sesuai quantity item (BR-14)

### 4.5 Riwayat Transaksi Shift
- [ ] `GET /orders` — List order kasir pada shift aktif (filter: shift saat ini)
- [ ] Tampilkan: nomor transaksi, waktu, meja, total, status
- [ ] Kasir hanya bisa lihat transaksi shift miliknya (BR, section 2.2)
- [ ] Test: List order → hanya dari shift aktif kasir tersebut
- [ ] Test: Detail order menampilkan items dengan benar

---

## Phase 5: Dashboard & Laporan (Owner)

### 5.1 Dashboard Revenue
- [ ] `GET /reports/revenue` — Revenue hari ini, minggu ini, bulan ini + perbandingan periode sebelumnya (%)
- [ ] `GET /reports/revenue/chart` — Data grafik tren revenue harian 30 hari terakhir
- [ ] Filter: rentang tanggal kustom
- [ ] Hanya hitung dari transaksi `paid`
- [ ] Test: Revenue harian akurat berdasarkan transaksi paid
- [ ] Test: Persentase perbandingan periode terhitung benar

### 5.2 Produk Terlaris
- [ ] `GET /reports/top-products` — Top 10 produk, quantity terjual, total revenue
- [ ] Filter: hari ini / minggu ini / bulan ini / custom
- [ ] Test: Ranking produk sesuai quantity
- [ ] Test: Revenue per produk terhitung benar

### 5.3 Transaksi per Cashier
- [ ] `GET /reports/cashier-performance` — Jumlah transaksi & revenue per kasir
- [ ] Filter: per periode
- [ ] Test: Data per kasir sesuai filter tanggal

### 5.4 Export CSV
- [ ] `GET /export/transactions` — Export transaksi + filter tanggal → CSV
- [ ] `GET /export/top-products` — Export produk terlaris → CSV
- [ ] `GET /export/stock-movements` — Export riwayat stok → CSV
- [ ] Nama file: `{jenis}_{tanggal}.csv`
- [ ] Kolom CSV transaksi: ID, tanggal, kasir, meja, total, diskon, metode bayar, status
- [ ] Test: CSV terdownload dengan data & header benar

---

## Phase 6: Business Rules Enforcement

### 6.1 Verifikasi Semua BR
- [ ] BR-01: Semua halaman hanya bisa diakses user yang sudah login
- [ ] BR-02: Kasir tidak bisa akses endpoint owner → 403
- [ ] BR-03: Password di-hash bcrypt, tidak pernah plain text
- [ ] BR-04: Sesi kadaluarsa setelah 8 jam tidak aktif
- [ ] BR-05: Kasir wajib buka shift sebelum buat transaksi
- [ ] BR-06: Satu kasir hanya satu shift aktif
- [ ] BR-07: Shift closed tidak bisa dibuka kembali
- [ ] BR-08: Transaksi hanya bisa dibuat jika ada shift aktif
- [ ] BR-09: Total setelah diskon tidak boleh negatif (min Rp 0)
- [ ] BR-10: Satu transaksi satu promo
- [ ] BR-11: Status order hanya berubah via webhook Midtrans
- [ ] BR-12: Items tidak bisa diubah setelah status `checkout`
- [ ] BR-13: Transaksi `paid` tidak bisa diubah/dibatalkan
- [ ] BR-14: Stok berkurang hanya setelah webhook konfirmasi
- [ ] BR-15: Produk stok 0 tidak bisa dipilih
- [ ] BR-16: Setiap perubahan stok tercatat di stock_movements
- [ ] BR-17: Soft delete produk tetap terhubung ke transaksi lama
- [ ] BR-18: Promo aktif = status aktif + dalam rentang tanggal

---

## Phase 7: Final Testing & Polish

### 7.1 Integration Testing
- [ ] Test flow lengkap: Login → Buka shift → Buat order → Apply promo → Checkout → Webhook → Paid → Tutup shift
- [ ] Test: Stok konsisten setelah multiple transaksi
- [ ] Test: Laporan revenue konsisten dengan transaksi aktual

### 7.2 Postman Collection
- [ ] Verifikasi Postman collection (`postman_collection.json`) sesuai dengan implementasi
- [ ] Verifikasi environment variables (local & production)
- [ ] Dokumentasi cara penggunaan

### 7.3 Deployment Preparation
- [ ] Setup `.env.production`
- [ ] Konfigurasi Midtrans production keys
- [ ] Setup webhook URL di dashboard Midtrans
- [ ] Optimize: `php artisan config:cache`, `route:cache`

---

*Dokumen ini selaras dengan PRD v1.0, SCHEMA v1.0, dan API Contract v1.0.*
