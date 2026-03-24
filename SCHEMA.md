# SCHEMA — Database Design: Coffee Shop POS

**Versi:** 1.0  
**Tanggal:** 24 Maret 2026  
**Database:** MySQL 8.x  
**Dibuat dari:** PRD v1.0

---

## 1. Daftar Tabel

| Tabel | Deskripsi |
|-------|-----------|
| `users` | Akun pengguna sistem (owner & kasir) |
| `categories` | Kategori produk (Kopi, Makanan, dll.) |
| `products` | Data produk/menu yang dijual |
| `tables` | Data meja di coffee shop |
| `promos` | Data promo dan diskon yang dapat diterapkan |
| `shifts` | Rekaman shift kerja kasir |
| `orders` | Header transaksi pelanggan |
| `order_items` | Detail item produk dalam satu transaksi |
| `payments` | Rekaman pembayaran Midtrans per transaksi |
| `stock_movements` | Riwayat setiap perubahan stok produk |

---

## 2. Definisi Tabel & Kolom

---

### 2.1 `users`

Menyimpan akun semua pengguna sistem — owner dan kasir. Owner dibuat langsung lewat seeder/CLI, kasir dikelola oleh owner lewat UI.

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `name` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap pengguna |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash bcrypt |
| `role` | `ENUM('owner','cashier')` | `NOT NULL` | Role pengguna |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT TRUE` | `TRUE` = aktif, `FALSE` = nonaktif |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Catatan:** Tidak ada `deleted_at`. Akun kasir tidak dihapus permanen (BR-03, section 3.5); cukup dinonaktifkan via `is_active`. Riwayat transaksi kasir tetap terjaga.

---

### 2.2 `categories`

Kategori untuk mengelompokkan produk. Dapat di-CRUD oleh owner.

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `name` | `VARCHAR(100)` | `NOT NULL, UNIQUE` | Nama kategori (mis. "Kopi", "Makanan") |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Catatan:** Tidak ada soft delete. Kategori yang masih memiliki produk aktif diblokir dari penghapusan di level aplikasi (section 3.2), bukan lewat cascade di DB.

---

### 2.3 `products`

Data master semua produk/menu. Mendukung soft delete agar riwayat transaksi tidak rusak (BR-17).

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `category_id` | `VARCHAR(36)` | `NOT NULL, FK → categories.id` | Kategori produk |
| `name` | `VARCHAR(150)` | `NOT NULL` | Nama produk |
| `price` | `BIGINT UNSIGNED` | `NOT NULL` | Harga jual dalam **sen** (Rp 15.000 → `1500000`) |
| `image_url` | `VARCHAR(500)` | `NULL` | Path/URL foto produk |
| `stock` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Stok saat ini |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT TRUE` | `TRUE` = aktif, muncul di kasir |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |
| `deleted_at` | `TIMESTAMP` | `NULL` | Soft delete; `NULL` = tidak dihapus |

---

### 2.4 `tables`

Data meja yang tersedia di coffee shop. Dapat di-CRUD oleh owner.

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `name` | `VARCHAR(50)` | `NOT NULL, UNIQUE` | Nomor/nama meja (mis. "Meja 1", "VIP A") |
| `capacity` | `TINYINT UNSIGNED` | `NOT NULL` | Kapasitas tempat duduk |
| `description` | `VARCHAR(255)` | `NULL` | Keterangan tambahan (mis. "Dekat jendela") |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Catatan:** Tidak ada soft delete. Penghapusan meja yang sedang digunakan diblokir di level aplikasi (section 3.4).

---

### 2.5 `promos`

Data promo/diskon yang dapat diterapkan kasir ke transaksi. Mendukung soft delete agar snapshot diskon di order tetap valid.

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `name` | `VARCHAR(150)` | `NOT NULL` | Nama promo (mis. "Weekend Discount") |
| `type` | `ENUM('percentage','fixed')` | `NOT NULL` | Tipe diskon: persentase atau nominal tetap |
| `value` | `BIGINT UNSIGNED` | `NOT NULL` | Nilai diskon: % dalam basis poin (mis. `10` untuk 10%) atau sen (mis. `1000000` untuk Rp10.000) |
| `start_date` | `DATE` | `NOT NULL` | Tanggal mulai berlaku |
| `end_date` | `DATE` | `NOT NULL` | Tanggal berakhir |
| `is_active` | `BOOLEAN` | `NOT NULL, DEFAULT TRUE` | Toggle manual oleh owner |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |
| `deleted_at` | `TIMESTAMP` | `NULL` | Soft delete |

> **Catatan:** Kolom `value` untuk tipe `percentage` menyimpan bilangan bulat (mis. `10` = 10%). Ini menghindari angka pecahan dan menjaga konsistensi tipe `BIGINT`. Konversi dilakukan di layer aplikasi.

---

### 2.6 `shifts`

Merekam setiap sesi kerja kasir dari buka hingga tutup shift (section 4.1, BR-05 s.d. BR-07).

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `user_id` | `VARCHAR(36)` | `NOT NULL, FK → users.id` | Kasir pemilik shift |
| `status` | `ENUM('open','closed')` | `NOT NULL, DEFAULT 'open'` | Status shift saat ini |
| `opening_cash` | `BIGINT UNSIGNED` | `NOT NULL` | Modal kas awal dalam **sen** |
| `closing_cash` | `BIGINT UNSIGNED` | `NULL` | Kas fisik saat tutup shift (sen); `NULL` jika belum ditutup |
| `cash_difference` | `BIGINT` | `NULL` | Selisih (kas fisik − modal − pendapatan tunai) dalam sen; bisa negatif |
| `opened_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu shift dibuka |
| `closed_at` | `TIMESTAMP` | `NULL` | Waktu shift ditutup; `NULL` jika masih buka |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Catatan:** `cash_difference` menggunakan `BIGINT` (bukan `UNSIGNED`) karena nilainya bisa negatif jika kas fisik kurang dari yang seharusnya.

---

### 2.7 `orders`

Header/kepala transaksi. Satu record = satu transaksi pelanggan (section 4.2–4.4, BR-08 s.d. BR-13).

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4; digunakan sebagai `order_id` ke Midtrans |
| `shift_id` | `VARCHAR(36)` | `NOT NULL, FK → shifts.id` | Shift pada saat transaksi dibuat |
| `user_id` | `VARCHAR(36)` | `NOT NULL, FK → users.id` | Kasir yang memproses transaksi |
| `table_id` | `VARCHAR(36)` | `NULL, FK → tables.id` | Meja pelanggan; `NULL` jika take away |
| `promo_id` | `VARCHAR(36)` | `NULL, FK → promos.id` | Promo yang diterapkan; `NULL` jika tidak ada |
| `status` | `ENUM('pending','checkout','paid','cancelled')` | `NOT NULL, DEFAULT 'pending'` | Status transaksi |
| `subtotal` | `BIGINT UNSIGNED` | `NOT NULL` | Total sebelum diskon dalam **sen** |
| `discount_amount` | `BIGINT UNSIGNED` | `NOT NULL, DEFAULT 0` | Nilai diskon yang terapkan (dalam sen) |
| `total` | `BIGINT UNSIGNED` | `NOT NULL` | Total akhir setelah diskon dalam **sen** |
| `payment_method` | `VARCHAR(50)` | `NULL` | Metode bayar dari Midtrans (mis. `gopay`, `bank_transfer`); diisi setelah `paid` |
| `midtrans_snap_token` | `VARCHAR(255)` | `NULL` | Snap token dari Midtrans untuk membuka payment popup |
| `midtrans_transaction_id` | `VARCHAR(255)` | `NULL` | ID transaksi dari sisi Midtrans |
| `notes` | `TEXT` | `NULL` | Catatan kasir untuk transaksi ini |
| `paid_at` | `TIMESTAMP` | `NULL` | Waktu konfirmasi pembayaran dari webhook Midtrans |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu transaksi dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Status flow:** `pending` → `checkout` (saat Snap dibuka) → `paid` (via webhook) atau `cancelled` (gagal/batal).

---

### 2.8 `order_items`

Detail item produk dalam satu transaksi. Menyimpan **snapshot harga** saat transaksi terjadi agar perubahan harga produk di masa depan tidak merusak data historis.

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `order_id` | `VARCHAR(36)` | `NOT NULL, FK → orders.id` | Transaksi induk |
| `product_id` | `VARCHAR(36)` | `NOT NULL, FK → products.id` | Produk yang dibeli |
| `product_name` | `VARCHAR(150)` | `NOT NULL` | **Snapshot** nama produk saat transaksi |
| `unit_price` | `BIGINT UNSIGNED` | `NOT NULL` | **Snapshot** harga satuan saat transaksi (sen) |
| `quantity` | `SMALLINT UNSIGNED` | `NOT NULL` | Jumlah produk yang dibeli |
| `subtotal` | `BIGINT UNSIGNED` | `NOT NULL` | `unit_price × quantity` dalam sen |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu data dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Mengapa snapshot?** Jika harga produk diubah di tabel `products`, total pada faktur lama harus tetap mencerminkan harga aslinya. Menyimpan `product_name` sebagai snapshot juga mengamankan soft-deleted product dari kehilangan nama di laporan (BR-17).

---

### 2.9 `payments`

Menyimpan rekaman pembayaran dari Midtrans untuk setiap order. Memisahkan data payment dari `orders` agar raw webhook notification dapat disimpan tanpa menggemukkan tabel transaksi utama.

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `order_id` | `VARCHAR(36)` | `NOT NULL, FK → orders.id` | Order yang dibayar |
| `midtrans_order_id` | `VARCHAR(100)` | `NOT NULL` | Order ID yang dikirim ke Midtrans (biasanya sama dengan `order_id`) |
| `midtrans_transaction_id` | `VARCHAR(100)` | `NULL` | ID transaksi dari sisi Midtrans; diisi setelah notifikasi diterima |
| `status` | `ENUM('pending','paid','failed','expired')` | `NOT NULL, DEFAULT 'pending'` | Status pembayaran sesuai notifikasi Midtrans |
| `amount` | `BIGINT UNSIGNED` | `NOT NULL` | Jumlah yang dibayar dalam **sen** |
| `payment_type` | `VARCHAR(50)` | `NULL` | Metode pembayaran dari Midtrans (mis. `gopay`, `bank_transfer`, `qris`) |
| `raw_notification` | `JSON` | `NULL` | Payload mentah webhook notification dari Midtrans |
| `paid_at` | `TIMESTAMP` | `NULL` | Waktu pembayaran dikonfirmasi; diisi dari field `settlement_time` Midtrans |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu record dibuat |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Mengapa `raw_notification` disimpan?** Payload webhook Midtrans harus dapat diverifikasi ulang (signature key check) dan menjadi audit trail jika terjadi dispute pembayaran. Tipe `JSON` memudahkan query field tertentu tanpa parsing di aplikasi.

---

### 2.10 `stock_movements`

Log immutable setiap perubahan stok — baik otomatis dari penjualan maupun manual dari owner (section 3.3, BR-14 s.d. BR-16).

| Kolom | Tipe Data | Constraint | Keterangan |
|-------|-----------|------------|------------|
| `id` | `VARCHAR(36)` | `PRIMARY KEY` | UUID v4 |
| `product_id` | `VARCHAR(36)` | `NOT NULL, FK → products.id` | Produk yang stoknya berubah |
| `type` | `ENUM('sale','manual_add','manual_subtract')` | `NOT NULL` | Jenis pergerakan stok |
| `quantity_change` | `INT` | `NOT NULL` | Jumlah perubahan: positif = tambah, negatif = kurang |
| `stock_before` | `INT UNSIGNED` | `NOT NULL` | Stok sebelum perubahan |
| `stock_after` | `INT UNSIGNED` | `NOT NULL` | Stok setelah perubahan |
| `reference_id` | `VARCHAR(36)` | `NULL` | `order_id` jika tipe `sale`; `NULL` jika manual |
| `notes` | `VARCHAR(255)` | `NULL` | Keterangan alasan (wajib untuk manual, opsional untuk sale) |
| `user_id` | `VARCHAR(36)` | `NOT NULL, FK → users.id` | User yang memicu perubahan (owner untuk manual, kasir untuk sale) |
| `created_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Waktu pergerakan terjadi |
| `updated_at` | `TIMESTAMP` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP` | Waktu data diperbarui |

> **Catatan:** Tabel ini hanya boleh di-INSERT, tidak pernah di-UPDATE atau DELETE. Kolom `updated_at` tetap ada untuk konsistensi framework (Laravel Eloquent), namun secara bisnis nilainya sama dengan `created_at`.

---

## 3. Relasi Antar Tabel (Foreign Keys)

```
users ──────────────< shifts (user_id)
users ──────────────< orders (user_id)
users ──────────────< stock_movements (user_id)

categories ─────────< products (category_id)

shifts ──────────────< orders (shift_id)
tables ──────────────< orders (table_id)        [nullable]
promos ──────────────< orders (promo_id)         [nullable]

orders ──────────────< order_items (order_id)
orders ──────────────< payments (order_id)
products ────────────< order_items (product_id)

products ────────────< stock_movements (product_id)
```

### Ringkasan Foreign Key

| Tabel (FK) | Kolom | Referensi | ON DELETE | ON UPDATE |
|------------|-------|-----------|-----------|-----------|
| `products` | `category_id` | `categories.id` | `RESTRICT` | `CASCADE` |
| `shifts` | `user_id` | `users.id` | `RESTRICT` | `CASCADE` |
| `orders` | `shift_id` | `shifts.id` | `RESTRICT` | `CASCADE` |
| `orders` | `user_id` | `users.id` | `RESTRICT` | `CASCADE` |
| `orders` | `table_id` | `tables.id` | `SET NULL` | `CASCADE` |
| `orders` | `promo_id` | `promos.id` | `SET NULL` | `CASCADE` |
| `order_items` | `order_id` | `orders.id` | `CASCADE` | `CASCADE` |
| `payments` | `order_id` | `orders.id` | `RESTRICT` | `CASCADE` |
| `order_items` | `product_id` | `products.id` | `RESTRICT` | `CASCADE` |
| `stock_movements` | `product_id` | `products.id` | `RESTRICT` | `CASCADE` |
| `stock_movements` | `user_id` | `users.id` | `RESTRICT` | `CASCADE` |

> **Semua FK menggunakan `RESTRICT` kecuali yang nullable.** Ini mencegah penghapusan data induk yang masih direferensikan — selaras dengan aturan bisnis PRD (section 3.2, 3.4, 3.5). `orders.table_id` dan `orders.promo_id` menggunakan `SET NULL` karena kedua kolom memang nullable.

---

## 4. Keputusan Desain

### 4.1 UUID sebagai Primary Key

Semua PK menggunakan `VARCHAR(36)` berisi UUID v4 (format `xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx`).

**Alasan:**
- **Prediktabilitas:** ID berupa angka berurutan (`AUTO_INCREMENT`) dapat ditebak oleh pengguna, yang menimbulkan risiko keamanan (IDOR). UUID tidak berurutan dan tidak mudah ditebak.
- **Integrasi Midtrans:** `orders.id` dipakai langsung sebagai `order_id` di Midtrans. UUID memastikan keunikan global tanpa koordinasi di sisi Midtrans.
- **Skalabilitas:** UUID memungkinkan pembuatan ID di aplikasi (bukan di DB), sehingga lebih mudah jika nantinya perlu replikasi atau merge data.

**Trade-off yang diterima:** Index UUID lebih besar dan sedikit lebih lambat dibandingkan integer. Untuk skala coffee shop skala menengah, dampaknya tidak signifikan.

---

### 4.2 BIGINT UNSIGNED untuk Harga & Uang (dalam Sen)

Semua kolom yang merepresentasikan nilai uang (`price`, `opening_cash`, `subtotal`, `discount_amount`, `total`, dll.) menggunakan `BIGINT UNSIGNED` dengan satuan **sen** (1 Rupiah = 100 sen).

**Alasan:**
- **Presisi tanpa floating point:** `DECIMAL` atau `FLOAT` rentan terhadap error pembulatan (floating-point arithmetic). Menyimpan dalam bilangan bulat sen mengeliminasi masalah ini sepenuhnya.
- **Harga Rupiah tidak pernah menggunakan pecahan sen:** Semua harga dalam Rupiah adalah bilangan bulat, sehingga mengalikannya dengan 100 tetap menghasilkan bilangan bulat.
- **BIGINT vs INT:** Harga produk kopi premium bisa mencapai Rp500.000 (= 50.000.000 sen). Kapasitas `INT UNSIGNED` maksimal ±4,29 miliar sen (≈ Rp42 juta), cukup untuk total satu transaksi normal. Namun, untuk keamanan dan konsistensi (terutama jika total order besar), `BIGINT UNSIGNED` dipilih.

**Konvensi penggunaan:** Aplikasi Laravel selalu membagi dengan 100 sebelum menampilkan ke user dan mengalikan dengan 100 sebelum menyimpan ke DB.

---

### 4.3 ENUM untuk Kolom Status

Kolom seperti `users.role`, `orders.status`, `shifts.status`, `promos.type`, dan `stock_movements.type` menggunakan `ENUM`.

**Alasan:**
- **Validasi di level DB:** DB akan menolak nilai selain yang terdaftar, sehingga ada lapisan validasi tambahan di luar aplikasi.
- **Efisiensi penyimpanan:** MySQL menyimpan ENUM hanya 1–2 byte, lebih efisien dari VARCHAR.
- **Self-documenting:** Schema langsung menunjukkan nilai-nilai yang valid.

**Trade-off:** Menambah nilai ENUM baru memerlukan `ALTER TABLE` (migrasi DB). Ini diterima karena nilai-nilai tersebut sangat jarang berubah.

---

### 4.4 Snapshot Harga & Nama Produk di `order_items`

Kolom `product_name` dan `unit_price` di tabel `order_items` menyimpan salinan data pada saat transaksi terjadi, bukan hanya FK ke `products`.

**Alasan:**
- Jika harga produk diubah oleh owner, seluruh laporan historis dan struk lama harus tetap menampilkan harga yang benar saat transaksi berlangsung.
- Jika produk di-soft-delete, nama produk masih bisa ditampilkan di laporan lama tanpa JOIN yang gagal.
- Ini adalah praktik standar dalam desain sistem keuangan dan e-commerce.

---

### 4.5 Soft Delete Selektif

Tidak semua tabel menggunakan soft delete. Tabel dipilih berdasarkan kebutuhan bisnis:

| Tabel | Soft Delete? | Alasan |
|-------|-------------|--------|
| `users` | ✗ | Kasir dinonaktifkan via `is_active`, tidak dihapus. |
| `categories` | ✗ | Penghapusan diblokir di aplikasi jika masih punya produk. |
| `products` | ✓ | BR-17: produk lama harus tetap terhubung ke transaksi lama. |
| `tables` | ✗ | Penghapusan diblokir di aplikasi jika sedang dalam transaksi aktif. |
| `promos` | ✓ | Promo lama harus tetap terhubung ke order yang pernah menggunakannya. |
| `shifts` | ✗ | Data shift tidak dihapus oleh siapapun. |
| `orders` | ✗ | BR (section 2.1): owner tidak dapat menghapus transaksi yang sudah selesai. |
| `order_items` | ✗ | Dihapus bersama order via `CASCADE` (jika order di-cancel sebelum paid). |
| `payments` | ✗ | Audit trail pembayaran; tidak pernah dihapus. |
| `stock_movements` | ✗ | Log immutable; tidak pernah dihapus. |

---

### 4.6 Kolom `reference_id` di `stock_movements` (Polimorfik Sederhana)

Kolom `reference_id` di `stock_movements` menyimpan `order_id` untuk tipe `sale`, atau `NULL` untuk penyesuaian manual — tanpa FK constraint eksplisit.

**Alasan:**
- FK constraint tidak bisa dibuat ke dua tabel berbeda sekaligus dalam satu kolom.
- Nilai `type` sudah cukup untuk mengidentifikasi sumber referensi di level aplikasi.
- Untuk tipe `sale`, validitas referensi dijaga oleh logika aplikasi, bukan oleh DB constraint.

---

### 4.7 Pemisahan `opened_at` / `closed_at` dari `created_at` / `updated_at` di `shifts`

Tabel `shifts` memiliki empat kolom timestamp: `opened_at`, `closed_at`, `created_at`, `updated_at`.

**Alasan:**
- `opened_at` dan `closed_at` adalah **event bisnis** yang ditampilkan ke user di UI (struk shift, laporan).
- `created_at` dan `updated_at` adalah **metadata teknis** untuk audit trail dan konsistensi framework.
- Memisahkan keduanya menghindari ambiguitas semantik: `created_at` = saat record DB dibuat (yang bisa berbeda dengan waktu kasir resmi membuka shift jika ada lag teknis).

---

*Dokumen ini selaras dengan PRD v1.0 dan dimaksudkan sebagai referensi tunggal desain database sebelum migrasi ditulis.*
