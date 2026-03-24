# API Contract — Coffee Shop POS

**Versi:** 1.0  
**Tanggal:** 24 Maret 2026  
**Backend:** Laravel  
**Dibuat dari:** PRD v1.0 & SCHEMA v1.0

---

## 1. Base URL & Versioning

```
Base URL : /api/v1
Full URL : https://{domain}/api/v1
```

Semua endpoint berada di bawah prefix `/api/v1`.

---

## 2. Authentication

Sistem menggunakan **Bearer Token** (Laravel Sanctum).

### Header untuk semua Protected Endpoint

```http
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

Token didapat dari endpoint `POST /auth/login`. Token tidak memiliki expiry otomatis, namun sesi dianggap kadaluarsa setelah 8 jam tidak aktif (BR-04) — enforcement dilakukan di middleware.

---

## 3. Standard Response Format

### 3.1 Sukses

```json
{
  "success": true,
  "message": "Deskripsi singkat hasil operasi",
  "data": { ... }
}
```

Untuk response list/collection, `data` berbentuk objek paginasi:

```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [ ... ],
    "meta": {
      "current_page": 1,
      "per_page": 15,
      "total": 42,
      "last_page": 3
    }
  }
}
```

### 3.2 Error

```json
{
  "success": false,
  "message": "Deskripsi error yang dapat dibaca manusia",
  "errors": {
    "field_name": ["Pesan validasi spesifik"]
  }
}
```

Field `errors` hanya muncul pada error validasi (422). Untuk error lain, field ini dihilangkan.

### 3.3 HTTP Status Code yang Digunakan

| Kode | Kondisi |
|------|---------|
| `200 OK` | Request berhasil (GET, PUT, PATCH) |
| `201 Created` | Resource berhasil dibuat (POST) |
| `204 No Content` | Berhasil tanpa response body (DELETE) |
| `400 Bad Request` | Request tidak valid secara logika bisnis |
| `401 Unauthorized` | Token tidak ada atau kadaluarsa |
| `403 Forbidden` | Token valid tapi role tidak memiliki akses |
| `404 Not Found` | Resource tidak ditemukan |
| `409 Conflict` | Konflik state (misal: shift sudah open) |
| `422 Unprocessable Entity` | Gagal validasi input |
| `500 Internal Server Error` | Error tak terduga di server |

---

## 4. Endpoints

---

## 4.1 Auth

### `POST /auth/login`

Login untuk semua user (owner & cashier).

**Akses:** Public

**Request Body:**
```json
{
  "username": "kasir01",
  "password": "secret123"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": {
    "token": "1|aBcDeFgHiJkLmNoPqRsTuVwXyZ",
    "user": {
      "id": "550e8400-e29b-41d4-a716-446655440000",
      "name": "Budi Santoso",
      "username": "kasir01",
      "role": "cashier",
      "is_active": true
    }
  }
}
```

**Response 401:**
```json
{
  "success": false,
  "message": "Username atau password salah"
}
```

**Response 403:**
```json
{
  "success": false,
  "message": "Akun Anda telah dinonaktifkan. Hubungi owner."
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "username": ["Field username wajib diisi."],
    "password": ["Field password wajib diisi."]
  }
}
```

---

### `POST /auth/logout`

Logout dan invalidate token aktif.

**Akses:** Owner, Cashier

**Request Body:** _(kosong)_

**Response 200:**
```json
{
  "success": true,
  "message": "Logout berhasil",
  "data": null
}
```

---

### `GET /auth/me`

Mendapatkan profil user yang sedang login.

**Akses:** Owner, Cashier

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "550e8400-e29b-41d4-a716-446655440000",
    "name": "Budi Santoso",
    "username": "kasir01",
    "role": "cashier",
    "is_active": true,
    "created_at": "2026-03-01T08:00:00+07:00"
  }
}
```

---

## 4.2 Categories

### `GET /categories`

Daftar semua kategori.

**Akses:** Owner, Cashier

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `search` | string | Filter nama kategori |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "cat-uuid-1",
        "name": "Kopi",
        "created_at": "2026-03-01T08:00:00+07:00",
        "updated_at": "2026-03-01T08:00:00+07:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "per_page": 15,
      "total": 4,
      "last_page": 1
    }
  }
}
```

---

### `POST /categories`

Buat kategori baru.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Makanan"
}
```

**Response 201:**
```json
{
  "success": true,
  "message": "Kategori berhasil dibuat",
  "data": {
    "id": "cat-uuid-2",
    "name": "Makanan",
    "created_at": "2026-03-24T21:00:00+07:00",
    "updated_at": "2026-03-24T21:00:00+07:00"
  }
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "name": ["Nama kategori wajib diisi.", "Nama kategori sudah digunakan."]
  }
}
```

---

### `GET /categories/{id}`

Detail satu kategori.

**Akses:** Owner

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "cat-uuid-1",
    "name": "Kopi",
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-01T08:00:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Kategori tidak ditemukan"
}
```

---

### `PUT /categories/{id}`

Update kategori.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Non-Kopi"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Kategori berhasil diupdate",
  "data": {
    "id": "cat-uuid-1",
    "name": "Non-Kopi",
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-24T21:05:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Kategori tidak ditemukan"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "name": ["Nama kategori sudah digunakan."]
  }
}
```

---

### `DELETE /categories/{id}`

Hapus kategori.

**Akses:** Owner

**Response 204:** _(no content)_

**Response 404:**
```json
{
  "success": false,
  "message": "Kategori tidak ditemukan"
}
```

**Response 409:**
```json
{
  "success": false,
  "message": "Kategori tidak dapat dihapus karena masih memiliki produk aktif"
}
```

---

## 4.3 Products

### `GET /products`

Daftar produk (dengan filter).

**Akses:** Owner, Cashier

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `search` | string | Filter nama produk |
| `category_id` | uuid | Filter per kategori |
| `is_active` | boolean | Filter status aktif/nonaktif |
| `in_stock` | boolean | Jika `true`, hanya tampil produk dengan stok > 0 |
| `page` | integer | Nomor halaman (default: 1) |
| `per_page` | integer | Jumlah per halaman (default: 15) |

> Endpoint ini digunakan kasir untuk memilih produk — filter `is_active=true&in_stock=true` diterapkan secara default di layar kasir.

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "prod-uuid-1",
        "category": {
          "id": "cat-uuid-1",
          "name": "Kopi"
        },
        "name": "Americano",
        "price": 2500000,
        "price_formatted": "Rp25.000",
        "image_url": "/storage/products/americano.jpg",
        "stock": 50,
        "is_active": true,
        "created_at": "2026-03-01T08:00:00+07:00",
        "updated_at": "2026-03-01T08:00:00+07:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "per_page": 15,
      "total": 20,
      "last_page": 2
    }
  }
}
```

---

### `POST /products`

Tambah produk baru. Menggunakan `multipart/form-data` untuk upload foto.

**Akses:** Owner

**Request Body (`multipart/form-data`):**
| Field | Tipe | Wajib | Keterangan |
|-------|------|-------|------------|
| `name` | string | ✓ | Nama produk |
| `category_id` | uuid | ✓ | ID kategori |
| `price` | integer | ✓ | Harga dalam sen (misal: `2500000` untuk Rp25.000) |
| `stock` | integer | ✓ | Stok awal (≥ 0) |
| `is_active` | boolean | ✗ | Default: `true` |
| `image` | file | ✗ | Foto produk (jpg/png, maks 2MB) |

**Response 201:**
```json
{
  "success": true,
  "message": "Produk berhasil ditambahkan",
  "data": {
    "id": "prod-uuid-new",
    "category": { "id": "cat-uuid-1", "name": "Kopi" },
    "name": "Espresso",
    "price": 2000000,
    "price_formatted": "Rp20.000",
    "image_url": "/storage/products/espresso.jpg",
    "stock": 100,
    "is_active": true,
    "created_at": "2026-03-24T21:10:00+07:00",
    "updated_at": "2026-03-24T21:10:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Kategori tidak ditemukan"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "name": ["Field nama produk wajib diisi."],
    "price": ["Field harga wajib diisi."],
    "stock": ["Stok tidak boleh negatif."]
  }
}
```

---

### `GET /products/{id}`

Detail satu produk.

**Akses:** Owner, Cashier

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "prod-uuid-1",
    "category": {
      "id": "cat-uuid-1",
      "name": "Kopi"
    },
    "name": "Americano",
    "price": 2500000,
    "price_formatted": "Rp25.000",
    "image_url": "/storage/products/americano.jpg",
    "stock": 50,
    "is_active": true,
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-01T08:00:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Produk tidak ditemukan"
}
```

---

### `POST /products/{id}`

Update produk. Menggunakan `multipart/form-data` karena bisa mengganti foto. Gunakan `POST` dengan `_method: PUT` (Laravel method spoofing).

**Akses:** Owner

**Request Body (`multipart/form-data`):**
| Field | Tipe | Keterangan |
|-------|------|------------|
| `_method` | string | Isi `PUT` |
| `name` | string | Nama produk |
| `category_id` | uuid | ID kategori |
| `price` | integer | Harga dalam sen |
| `is_active` | boolean | Status aktif |
| `image` | file | _(opsional)_ Foto baru; jika tidak dikirim, foto lama tetap |

**Response 200:**
```json
{
  "success": true,
  "message": "Produk berhasil diupdate",
  "data": {
    "id": "prod-uuid-1",
    "category": { "id": "cat-uuid-1", "name": "Kopi" },
    "name": "Americano Updated",
    "price": 2700000,
    "price_formatted": "Rp27.000",
    "image_url": "/storage/products/americano-new.jpg",
    "stock": 50,
    "is_active": true,
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-24T21:30:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Produk tidak ditemukan"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "price": ["Harga harus berupa angka positif."]
  }
}
```

---

### `DELETE /products/{id}`

Soft delete produk.

**Akses:** Owner

**Response 204:** _(no content)_

**Response 404:**
```json
{
  "success": false,
  "message": "Produk tidak ditemukan"
}
```

---

## 4.4 Stock

### `GET /stock`

Daftar stok semua produk aktif.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `search` | string | Filter nama produk |
| `category_id` | uuid | Filter per kategori |
| `low_stock` | boolean | Jika `true`, hanya tampil produk dengan stok = 0 |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "product_id": "prod-uuid-1",
        "product_name": "Americano",
        "category_name": "Kopi",
        "stock": 50
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 20, "last_page": 2 }
  }
}
```

---

### `POST /stock/{product_id}/adjust`

Penyesuaian stok manual oleh owner.

**Akses:** Owner

**Request Body:**
```json
{
  "type": "manual_add",
  "quantity": 50,
  "notes": "Restock dari supplier"
}
```

| Field | Nilai valid | Keterangan |
|-------|-------------|------------|
| `type` | `manual_add`, `manual_subtract` | Jenis penyesuaian |
| `quantity` | integer > 0 | Jumlah yang ditambah/dikurangi (selalu positif) |
| `notes` | string | Wajib diisi, alasan penyesuaian |

**Response 200:**
```json
{
  "success": true,
  "message": "Stok berhasil disesuaikan",
  "data": {
    "product_id": "prod-uuid-1",
    "product_name": "Americano",
    "stock_before": 50,
    "stock_after": 100,
    "change": 50
  }
}
```

**Errors:**
| Status | Kondisi |
|--------|---------|
| `400` | `manual_subtract` melebihi stok yang tersedia (stok akan negatif) |
| `404` | Produk tidak ditemukan |
| `422` | `quantity` ≤ 0 atau `notes` kosong |

---

### `GET /stock/{product_id}/movements`

Riwayat pergerakan stok satu produk.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `start_date` | date (Y-m-d) | Filter dari tanggal |
| `end_date` | date (Y-m-d) | Filter sampai tanggal |
| `type` | string | Filter: `sale`, `manual_add`, `manual_subtract` |
| `page` | integer | Nomor halaman |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "mov-uuid-1",
        "type": "sale",
        "quantity_change": -2,
        "stock_before": 52,
        "stock_after": 50,
        "reference_id": "order-uuid-1",
        "notes": null,
        "user": { "id": "user-uuid-1", "name": "Budi Santoso" },
        "created_at": "2026-03-24T14:30:00+07:00"
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 30, "last_page": 2 }
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Produk tidak ditemukan"
}
```

---

## 4.5 Tables

### `GET /tables`

Daftar semua meja.

**Akses:** Owner, Cashier

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "table-uuid-1",
        "name": "Meja 1",
        "capacity": 4,
        "description": "Dekat jendela",
        "created_at": "2026-03-01T08:00:00+07:00",
        "updated_at": "2026-03-01T08:00:00+07:00"
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 10, "last_page": 1 }
  }
}
```

---

### `POST /tables`

Tambah meja baru.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Meja 5",
  "capacity": 6,
  "description": "Area outdoor"
}
```

**Response 201:**
```json
{
  "success": true,
  "message": "Meja berhasil ditambahkan",
  "data": {
    "id": "table-uuid-5",
    "name": "Meja 5",
    "capacity": 6,
    "description": "Area outdoor",
    "created_at": "2026-03-24T21:15:00+07:00",
    "updated_at": "2026-03-24T21:15:00+07:00"
  }
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "name": ["Nama meja sudah digunakan."],
    "capacity": ["Kapasitas harus lebih dari 0."]
  }
}
```

---

### `GET /tables/{id}`

Detail satu meja.

**Akses:** Owner

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "table-uuid-1",
    "name": "Meja 1",
    "capacity": 4,
    "description": "Dekat jendela",
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-01T08:00:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Meja tidak ditemukan"
}
```

---

### `PUT /tables/{id}`

Update data meja.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Meja 5 VIP",
  "capacity": 8,
  "description": "Area outdoor dengan canopy"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Meja berhasil diupdate",
  "data": {
    "id": "table-uuid-5",
    "name": "Meja 5 VIP",
    "capacity": 8,
    "description": "Area outdoor dengan canopy",
    "created_at": "2026-03-24T21:15:00+07:00",
    "updated_at": "2026-03-24T22:00:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Meja tidak ditemukan"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "name": ["Nama meja sudah digunakan."]
  }
}
```

---

### `DELETE /tables/{id}`

Hapus meja.

**Akses:** Owner

**Response 204:** _(no content)_

**Response 404:**
```json
{
  "success": false,
  "message": "Meja tidak ditemukan"
}
```

**Response 409:**
```json
{
  "success": false,
  "message": "Meja tidak dapat dihapus karena sedang digunakan dalam transaksi yang belum selesai"
}
```

---

## 4.6 Users (Cashier Management)

### `GET /users`

Daftar semua akun kasir.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `search` | string | Filter nama atau username |
| `is_active` | boolean | Filter status aktif |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "user-uuid-1",
        "name": "Budi Santoso",
        "username": "kasir01",
        "role": "cashier",
        "is_active": true,
        "created_at": "2026-03-01T08:00:00+07:00"
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 3, "last_page": 1 }
  }
}
```

---

### `POST /users`

Buat akun kasir baru.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Siti Rahayu",
  "username": "kasir02",
  "password": "password123",
  "password_confirmation": "password123"
}
```

> Role selalu `cashier` — owner tidak dapat membuat akun owner baru melalui API ini.

**Response 201:**
```json
{
  "success": true,
  "message": "Akun kasir berhasil dibuat",
  "data": {
    "id": "user-uuid-new",
    "name": "Siti Rahayu",
    "username": "kasir02",
    "role": "cashier",
    "is_active": true,
    "created_at": "2026-03-24T21:20:00+07:00"
  }
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "username": ["Username sudah digunakan."],
    "password": ["Konfirmasi password tidak cocok."]
  }
}
```

---

### `GET /users/{id}`

Detail satu akun kasir.

**Akses:** Owner

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "user-uuid-1",
    "name": "Budi Santoso",
    "username": "kasir01",
    "role": "cashier",
    "is_active": true,
    "created_at": "2026-03-01T08:00:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "User tidak ditemukan"
}
```

---

### `PUT /users/{id}`

Update data kasir (nama, username, password, status aktif).

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Siti Rahayu Updated",
  "username": "kasir02",
  "is_active": false,
  "password": "newpassword123",
  "password_confirmation": "newpassword123"
}
```

> `password` bersifat opsional. Jika tidak dikirim, password lama tetap berlaku.

**Response 200:**
```json
{
  "success": true,
  "message": "Data kasir berhasil diupdate",
  "data": {
    "id": "user-uuid-1",
    "name": "Siti Rahayu Updated",
    "username": "kasir02",
    "role": "cashier",
    "is_active": false,
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-24T22:10:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "User tidak ditemukan"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "username": ["Username sudah digunakan oleh user lain."],
    "password": ["Konfirmasi password tidak cocok."]
  }
}
```

---

## 4.7 Promos

### `GET /promos`

Daftar semua promo.

**Akses:** Owner, Cashier

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `is_active` | boolean | Filter status aktif |
| `available` | boolean | Jika `true`, hanya promo yang aktif DAN dalam periode berlaku (untuk layar kasir) |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "promo-uuid-1",
        "name": "Weekend Discount",
        "type": "percentage",
        "value": 10,
        "start_date": "2026-03-01",
        "end_date": "2026-03-31",
        "is_active": true,
        "created_at": "2026-03-01T08:00:00+07:00",
        "updated_at": "2026-03-01T08:00:00+07:00"
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 2, "last_page": 1 }
  }
}
```

---

### `POST /promos`

Buat promo baru.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Promo Kemerdekaan",
  "type": "fixed",
  "value": 1000000,
  "start_date": "2026-08-17",
  "end_date": "2026-08-17",
  "is_active": true
}
```

| Field | Keterangan |
|-------|------------|
| `type` | `percentage` atau `fixed` |
| `value` | Jika `percentage`: bilangan bulat persen (mis. `10` untuk 10%). Jika `fixed`: nilai dalam sen (mis. `1000000` untuk Rp10.000) |

**Response 201:**
```json
{
  "success": true,
  "message": "Promo berhasil dibuat",
  "data": {
    "id": "promo-uuid-new",
    "name": "Promo Kemerdekaan",
    "type": "fixed",
    "value": 1000000,
    "start_date": "2026-08-17",
    "end_date": "2026-08-17",
    "is_active": true,
    "created_at": "2026-03-24T21:25:00+07:00",
    "updated_at": "2026-03-24T21:25:00+07:00"
  }
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "end_date": ["Tanggal selesai harus setelah tanggal mulai."],
    "value": ["Nilai diskon harus lebih dari 0."]
  }
}
```

---

### `GET /promos/{id}`

Detail satu promo.

**Akses:** Owner

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "promo-uuid-1",
    "name": "Weekend Discount",
    "type": "percentage",
    "value": 10,
    "start_date": "2026-03-01",
    "end_date": "2026-03-31",
    "is_active": true,
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-01T08:00:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Promo tidak ditemukan"
}
```

---

### `PUT /promos/{id}`

Update promo.

**Akses:** Owner

**Request Body:**
```json
{
  "name": "Weekend Discount Updated",
  "type": "percentage",
  "value": 15,
  "start_date": "2026-03-01",
  "end_date": "2026-04-30",
  "is_active": true
}
```

> Semua field opsional — hanya kirim field yang ingin diubah.

**Response 200:**
```json
{
  "success": true,
  "message": "Promo berhasil diupdate",
  "data": {
    "id": "promo-uuid-1",
    "name": "Weekend Discount Updated",
    "type": "percentage",
    "value": 15,
    "start_date": "2026-03-01",
    "end_date": "2026-04-30",
    "is_active": true,
    "created_at": "2026-03-01T08:00:00+07:00",
    "updated_at": "2026-03-24T22:20:00+07:00"
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Promo tidak ditemukan"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "end_date": ["Tanggal selesai harus setelah tanggal mulai."]
  }
}
```

---

### `DELETE /promos/{id}`

Soft delete promo.

**Akses:** Owner

**Response 204:** _(no content)_

**Response 404:**
```json
{
  "success": false,
  "message": "Promo tidak ditemukan"
}
```

---

## 4.8 Reports

### `GET /reports/revenue`

Ringkasan revenue dan tren harian.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Default | Keterangan |
|-------|------|---------|------------|
| `period` | string | `today` | `today`, `this_week`, `this_month`, `custom` |
| `start_date` | date | — | Wajib jika `period=custom` |
| `end_date` | date | — | Wajib jika `period=custom` |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "period": {
      "label": "Hari Ini",
      "start": "2026-03-24",
      "end": "2026-03-24"
    },
    "revenue": {
      "current": 15000000,
      "current_formatted": "Rp150.000",
      "previous": 12000000,
      "previous_formatted": "Rp120.000",
      "change_percentage": 25.0
    },
    "transaction_count": 12,
    "daily_trend": [
      { "date": "2026-02-24", "revenue": 9500000 },
      { "date": "2026-02-25", "revenue": 11000000 }
    ]
  }
}
```

---

### `GET /reports/top-products`

Daftar 10 produk terlaris.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Default | Keterangan |
|-------|------|---------|------------|
| `period` | string | `today` | `today`, `this_week`, `this_month`, `custom` |
| `start_date` | date | — | Wajib jika `period=custom` |
| `end_date` | date | — | Wajib jika `period=custom` |
| `limit` | integer | `10` | Jumlah produk yang ditampilkan |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "period": { "label": "Bulan Ini", "start": "2026-03-01", "end": "2026-03-31" },
    "items": [
      {
        "product_id": "prod-uuid-1",
        "product_name": "Americano",
        "quantity_sold": 120,
        "revenue": 300000000,
        "revenue_formatted": "Rp3.000.000"
      }
    ]
  }
}
```

---

### `GET /reports/cashier-summary`

Ringkasan transaksi & revenue per kasir.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Default | Keterangan |
|-------|------|---------|------------|
| `period` | string | `today` | `today`, `this_week`, `this_month`, `custom` |
| `start_date` | date | — | Wajib jika `period=custom` |
| `end_date` | date | — | Wajib jika `period=custom` |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "period": { "label": "Minggu Ini", "start": "2026-03-18", "end": "2026-03-24" },
    "items": [
      {
        "user_id": "user-uuid-1",
        "cashier_name": "Budi Santoso",
        "transaction_count": 45,
        "total_revenue": 112500000,
        "total_revenue_formatted": "Rp1.125.000"
      }
    ]
  }
}
```

---

### `GET /reports/export/transactions`

Export daftar transaksi ke CSV.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `start_date` | date | Filter dari tanggal (wajib) |
| `end_date` | date | Filter sampai tanggal (wajib) |

**Response 200:**  
Mengembalikan file CSV dengan header `Content-Disposition: attachment; filename="transaksi_2026-03-24.csv"`.

Kolom CSV: `ID Transaksi`, `Tanggal`, `Kasir`, `Meja`, `Subtotal`, `Diskon`, `Total`, `Metode Bayar`, `Status`

---

### `GET /reports/export/top-products`

Export laporan produk terlaris ke CSV.

**Akses:** Owner

**Query Params:** _(sama dengan `GET /reports/top-products`)_

**Response 200:** File CSV dengan kolom: `Nama Produk`, `Kategori`, `Jumlah Terjual`, `Total Revenue`

---

### `GET /reports/export/stock-movements`

Export riwayat pergerakan stok ke CSV.

**Akses:** Owner

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `start_date` | date | Filter dari tanggal (wajib) |
| `end_date` | date | Filter sampai tanggal (wajib) |
| `product_id` | uuid | _(opsional)_ Filter per produk |

**Response 200:** File CSV dengan kolom: `Tanggal`, `Produk`, `Tipe`, `Perubahan`, `Stok Sebelum`, `Stok Sesudah`, `Keterangan`, `User`

---

## 4.9 Shifts

### `GET /shifts/active`

Cek apakah kasir yang login memiliki shift aktif.

**Akses:** Cashier

**Response 200 (ada shift aktif):**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "shift-uuid-1",
    "status": "open",
    "opening_cash": 50000000,
    "opening_cash_formatted": "Rp500.000",
    "opened_at": "2026-03-24T08:00:00+07:00",
    "transaction_count": 5,
    "total_revenue": 12500000
  }
}
```

**Response 200 (tidak ada shift aktif):**
```json
{
  "success": true,
  "message": "Tidak ada shift aktif",
  "data": null
}
```

---

### `POST /shifts/open`

Buka shift baru.

**Akses:** Cashier

**Request Body:**
```json
{
  "opening_cash": 50000000
}
```

> `opening_cash` dalam satuan sen. Rp500.000 = `50000000`.

**Response 201:**
```json
{
  "success": true,
  "message": "Shift berhasil dibuka",
  "data": {
    "id": "shift-uuid-new",
    "status": "open",
    "opening_cash": 50000000,
    "opening_cash_formatted": "Rp500.000",
    "opened_at": "2026-03-24T08:00:00+07:00"
  }
}
```

**Response 409:**
```json
{
  "success": false,
  "message": "Anda sudah memiliki shift aktif. Tutup shift sebelumnya terlebih dahulu."
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "opening_cash": ["Modal kas tidak boleh negatif."]
  }
}
```

---

### `POST /shifts/close`

Tutup shift aktif kasir.

**Akses:** Cashier

**Request Body:**
```json
{
  "closing_cash": 62500000
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Shift berhasil ditutup",
  "data": {
    "id": "shift-uuid-1",
    "status": "closed",
    "opening_cash": 50000000,
    "opening_cash_formatted": "Rp500.000",
    "closing_cash": 62500000,
    "closing_cash_formatted": "Rp625.000",
    "cash_difference": 0,
    "cash_difference_formatted": "Rp0",
    "opened_at": "2026-03-24T08:00:00+07:00",
    "closed_at": "2026-03-24T21:30:00+07:00",
    "summary": {
      "transaction_count": 12,
      "total_revenue": 12500000,
      "total_revenue_formatted": "Rp125.000",
      "cash_revenue": 5000000
    }
  }
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Tidak ada shift aktif untuk kasir ini"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "closing_cash": ["Jumlah kas penutupan tidak boleh negatif."]
  }
}
```

---

### `GET /shifts/{id}/transactions`

Daftar transaksi dalam satu shift (digunakan saat tutup shift dan riwayat kasir).

**Akses:** Cashier _(hanya shift milik sendiri)_, Owner _(semua shift)_

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `status` | string | Filter: `pending`, `paid`, `cancelled` |
| `page` | integer | Nomor halaman |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "order-uuid-1",
        "table": { "id": "table-uuid-1", "name": "Meja 1" },
        "cashier": { "id": "user-uuid-1", "name": "Budi Santoso" },
        "status": "paid",
        "subtotal": 6500000,
        "discount_amount": 650000,
        "total": 5850000,
        "total_formatted": "Rp58.500",
        "payment_method": "gopay",
        "paid_at": "2026-03-24T14:35:00+07:00",
        "created_at": "2026-03-24T14:30:00+07:00"
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 12, "last_page": 1 }
  }
}
```

**Response 403:**
```json
{
  "success": false,
  "message": "Anda tidak memiliki akses ke shift ini"
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Shift tidak ditemukan"
}
```

---

## 4.10 Orders

### `GET /orders`

Daftar transaksi milik kasir pada shift aktifnya.

**Akses:** Cashier _(hanya shift aktif milik sendiri)_, Owner _(semua, dengan filter)_

**Query Params:**
| Param | Tipe | Keterangan |
|-------|------|------------|
| `shift_id` | uuid | _(Owner only)_ Filter per shift |
| `status` | string | Filter: `pending`, `checkout`, `paid`, `cancelled` |
| `start_date` | date | _(Owner only)_ Filter dari tanggal |
| `end_date` | date | _(Owner only)_ Filter sampai tanggal |
| `page` | integer | Nomor halaman |

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": "order-uuid-1",
        "table": { "id": "table-uuid-1", "name": "Meja 1" },
        "cashier": { "id": "user-uuid-1", "name": "Budi Santoso" },
        "status": "paid",
        "subtotal": 5000000,
        "discount_amount": 500000,
        "total": 4500000,
        "total_formatted": "Rp45.000",
        "payment_method": "gopay",
        "paid_at": "2026-03-24T14:35:00+07:00",
        "created_at": "2026-03-24T14:30:00+07:00"
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 12, "last_page": 1 }
  }
}
```

---

### `POST /orders`

Buat transaksi baru.

**Akses:** Cashier

**Request Body:**
```json
{
  "table_id": "table-uuid-1",
  "notes": "Extra sugar untuk kopi",
  "items": [
    { "product_id": "prod-uuid-1", "quantity": 2 },
    { "product_id": "prod-uuid-2", "quantity": 1 }
  ]
}
```

> `table_id` dan `notes` bersifat opsional. `items` minimal harus berisi 1 item.

**Response 201:**
```json
{
  "success": true,
  "message": "Transaksi berhasil dibuat",
  "data": {
    "id": "order-uuid-new",
    "shift_id": "shift-uuid-1",
    "table": { "id": "table-uuid-1", "name": "Meja 1" },
    "cashier": { "id": "user-uuid-1", "name": "Budi Santoso" },
    "promo": null,
    "status": "pending",
    "notes": "Extra sugar untuk kopi",
    "items": [
      {
        "id": "item-uuid-1",
        "product_id": "prod-uuid-1",
        "product_name": "Americano",
        "unit_price": 2500000,
        "quantity": 2,
        "subtotal": 5000000
      },
      {
        "id": "item-uuid-2",
        "product_id": "prod-uuid-2",
        "product_name": "Croissant",
        "unit_price": 1500000,
        "quantity": 1,
        "subtotal": 1500000
      }
    ],
    "subtotal": 6500000,
    "subtotal_formatted": "Rp65.000",
    "discount_amount": 0,
    "total": 6500000,
    "total_formatted": "Rp65.000",
    "created_at": "2026-03-24T14:30:00+07:00"
  }
}
```

**Response 400 (tidak ada shift aktif):**
```json
{
  "success": false,
  "message": "Anda harus membuka shift terlebih dahulu sebelum membuat transaksi"
}
```

**Response 400 (produk tidak tersedia):**
```json
{
  "success": false,
  "message": "Produk \"Americano\" tidak tersedia atau stok habis"
}
```

**Response 422:**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "items": ["Minimal harus ada 1 item dalam transaksi."],
    "items.0.quantity": ["Jumlah harus lebih dari 0."]
  }
}
```

---

### `GET /orders/{id}`

Detail lengkap satu transaksi.

**Akses:** Cashier _(hanya order milik shift sendiri)_, Owner _(semua order)_

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "order-uuid-1",
    "shift_id": "shift-uuid-1",
    "table": { "id": "table-uuid-1", "name": "Meja 1" },
    "cashier": { "id": "user-uuid-1", "name": "Budi Santoso" },
    "promo": {
      "id": "promo-uuid-1",
      "name": "Weekend Discount",
      "type": "percentage",
      "value": 10
    },
    "status": "paid",
    "notes": "Extra sugar untuk kopi",
    "items": [
      {
        "id": "item-uuid-1",
        "product_id": "prod-uuid-1",
        "product_name": "Americano",
        "unit_price": 2500000,
        "quantity": 2,
        "subtotal": 5000000
      },
      {
        "id": "item-uuid-2",
        "product_id": "prod-uuid-2",
        "product_name": "Croissant",
        "unit_price": 1500000,
        "quantity": 1,
        "subtotal": 1500000
      }
    ],
    "subtotal": 6500000,
    "subtotal_formatted": "Rp65.000",
    "discount_amount": 650000,
    "total": 5850000,
    "total_formatted": "Rp58.500",
    "payment": {
      "status": "paid",
      "payment_type": "gopay",
      "amount": 5850000,
      "paid_at": "2026-03-24T14:35:00+07:00"
    },
    "created_at": "2026-03-24T14:30:00+07:00",
    "updated_at": "2026-03-24T14:35:00+07:00"
  }
}
```

**Response 403:**
```json
{
  "success": false,
  "message": "Anda tidak memiliki akses ke transaksi ini"
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Transaksi tidak ditemukan"
}
```

---

### `PATCH /orders/{id}/promo`

Terapkan atau lepas promo pada order berstatus `pending`.

**Akses:** Cashier

**Request Body (terapkan promo):**
```json
{
  "promo_id": "promo-uuid-1"
}
```

**Request Body (lepas promo):**
```json
{
  "promo_id": null
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Promo berhasil diterapkan",
  "data": {
    "id": "order-uuid-1",
    "promo": {
      "id": "promo-uuid-1",
      "name": "Weekend Discount",
      "type": "percentage",
      "value": 10
    },
    "subtotal": 6500000,
    "discount_amount": 650000,
    "total": 5850000,
    "total_formatted": "Rp58.500"
  }
}
```

**Response 400 (bukan pending):**
```json
{
  "success": false,
  "message": "Promo hanya dapat diterapkan pada transaksi dengan status pending"
}
```

**Response 400 (promo tidak valid):**
```json
{
  "success": false,
  "message": "Promo tidak aktif atau sudah melewati tanggal berlaku"
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Transaksi atau promo tidak ditemukan"
}
```

---

### `POST /orders/{id}/checkout`

Inisiasi pembayaran via Midtrans Snap. Status order berubah dari `pending` ke `checkout`.

**Akses:** Cashier

**Request Body:** _(kosong)_

**Response 200:**
```json
{
  "success": true,
  "message": "Checkout berhasil, silakan selesaikan pembayaran",
  "data": {
    "order_id": "order-uuid-1",
    "snap_token": "66e4fa55-fdac-4ef9-91a5-d7d4de8a5689",
    "redirect_url": "https://app.sandbox.midtrans.com/snap/v2/vtweb/66e4fa55-fdac-4ef9-91a5-d7d4de8a5689"
  }
}
```

**Response 400 (bukan pending):**
```json
{
  "success": false,
  "message": "Transaksi hanya dapat di-checkout jika masih dalam status pending"
}
```

**Response 400 (items kosong):**
```json
{
  "success": false,
  "message": "Transaksi tidak memiliki item"
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Transaksi tidak ditemukan"
}
```

**Response 500:**
```json
{
  "success": false,
  "message": "Gagal membuat Snap Token. Silakan coba lagi."
}
```

---

### `DELETE /orders/{id}`

Batalkan order berstatus `pending`.

**Akses:** Cashier

**Response 200:**
```json
{
  "success": true,
  "message": "Transaksi berhasil dibatalkan",
  "data": {
    "id": "order-uuid-1",
    "status": "cancelled"
  }
}
```

**Response 400 (sudah paid):**
```json
{
  "success": false,
  "message": "Transaksi yang sudah dibayar tidak dapat dibatalkan"
}
```

**Response 400 (sedang checkout):**
```json
{
  "success": false,
  "message": "Transaksi sedang menunggu konfirmasi pembayaran Midtrans. Harap tunggu atau hubungi admin."
}
```

**Response 404:**
```json
{
  "success": false,
  "message": "Transaksi tidak ditemukan"
}
```

---

## 4.11 Payments

### `POST /payments/webhook`

Menerima notifikasi pembayaran dari Midtrans. **Endpoint ini dipanggil oleh Midtrans, bukan oleh client.**

**Akses:** Public _(validasi dilakukan via signature key dari Midtrans, bukan Bearer token)_

**Request Body (dikirim oleh Midtrans):**
```json
{
  "transaction_time": "2026-03-24 14:35:00",
  "transaction_status": "settlement",
  "transaction_id": "midtrans-txn-abc123",
  "order_id": "order-uuid-1",
  "payment_type": "gopay",
  "gross_amount": "58500.00",
  "signature_key": "abc123hash...",
  "settlement_time": "2026-03-24 14:35:00"
}
```

**Logika server:**
1. Validasi `signature_key` dari Midtrans.
2. Simpan/update record di tabel `payments`.
3. Jika `transaction_status` = `settlement` atau `capture`: set `orders.status = paid`, kurangi stok (BR-14).
4. Jika `transaction_status` = `deny`, `cancel`, atau `expire`: set `orders.status = cancelled`, `payments.status = failed/expired`.

**Response 200:**
```json
{
  "success": true,
  "message": "OK"
}
```

> Midtrans akan retry pengiriman webhook jika tidak menerima response `200`. Response selain `200` dianggap gagal oleh Midtrans.

---

### `GET /payments/{order_id}`

Cek status pembayaran untuk satu order.

**Akses:** Owner, Cashier

**Response 200:**
```json
{
  "success": true,
  "message": "OK",
  "data": {
    "id": "payment-uuid-1",
    "order_id": "order-uuid-1",
    "midtrans_order_id": "order-uuid-1",
    "midtrans_transaction_id": "midtrans-txn-abc123",
    "status": "paid",
    "amount": 5850000,
    "amount_formatted": "Rp58.500",
    "payment_type": "gopay",
    "paid_at": "2026-03-24T14:35:00+07:00",
    "created_at": "2026-03-24T14:30:00+07:00"
  }
}
```

**Response 200 (belum ada pembayaran):**
```json
{
  "success": true,
  "message": "Belum ada data pembayaran untuk order ini",
  "data": null
}
```

**Errors:**
| Status | Kondisi |
|--------|---------|
| `403` | Kasir mengakses payment dari order di luar shift-nya |
| `404` | Order tidak ditemukan |

---

## 5. Error Reference Cepat

| Status | Arti Umum | Contoh Kasus |
|--------|-----------|--------------|
| `400` | Logika bisnis ditolak | Checkout order yg sudah paid, buka shift saat sudah ada shift aktif |
| `401` | Tidak terautentikasi | Token tidak ada / expired |
| `403` | Tidak berhak | Kasir akses endpoint owner |
| `404` | Resource tidak ada | Product ID tidak ditemukan |
| `409` | Konflik state | Hapus kategori yang punya produk aktif |
| `422` | Validasi input gagal | Field wajib kosong, tipe data salah |

---

*Dokumen ini selaras dengan PRD v1.0 dan SCHEMA v1.0. Setiap perubahan business rule atau schema harus direfleksikan ke dokumen ini.*
