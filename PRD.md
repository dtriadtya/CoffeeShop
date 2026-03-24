# PRD — Sistem Point of Sales Coffee Shop

**Versi:** 1.0  
**Tanggal:** 24 Maret 2026  
**Status:** Draft  
**Tech Stack:** Laravel (Backend), MySQL (Database), Midtrans Snap (Payment Gateway)

---

## 1. Deskripsi Produk

### Apa Ini?

Sistem Point of Sales (POS) berbasis web yang dirancang khusus untuk coffee shop skala menengah. Sistem ini mengelola seluruh siklus operasional harian mulai dari pembukaan shift kasir, pencatatan transaksi pelanggan, penerapan promo, hingga pelaporan keuangan untuk pemilik usaha.

### Untuk Siapa?

| Pengguna | Deskripsi |
|----------|-----------|
| **Owner / Pemilik** | Pemilik atau manajer coffee shop yang membutuhkan visibilitas penuh atas operasional, keuangan, stok, dan performa bisnis. |
| **Cashier / Kasir** | Staf operasional yang bertugas melayani transaksi pelanggan sehari-hari di meja kasir. |

### Tujuan Bisnis

- Menggantikan pencatatan manual (buku kas / spreadsheet) dengan sistem digital yang terintegrasi.
- Mempercepat proses transaksi di kasir dan mengurangi human error.
- Memberikan laporan bisnis real-time kepada owner tanpa perlu rekapitulasi manual.
- Mendukung berbagai metode pembayaran digital melalui Midtrans Snap.

---

## 2. User Roles

### 2.1 Owner

Owner memiliki akses penuh ke seluruh sistem tanpa batasan.

**Hak Akses:**
- Mengakses semua halaman dan fitur sistem.
- Melihat, membuat, mengedit, dan menghapus semua data master (produk, kategori, meja, user, promo).
- Melihat laporan keuangan dan operasional secara keseluruhan lintas semua kasir dan semua shift.
- Mengekspor data laporan ke format CSV.
- Mengatur konfigurasi sistem (manajemen user cashier, manajemen stok).

**Batasan:**
- Owner tidak dapat menghapus data transaksi yang sudah selesai (hanya dapat melihat).

---

### 2.2 Cashier

Cashier hanya dapat mengakses fitur operasional yang dibutuhkan untuk menjalankan tugas hariannya.

**Hak Akses:**
- Membuka dan menutup shift kerja.
- Membuat dan memproses transaksi baru.
- Menerapkan promo aktif pada transaksi.
- Melihat riwayat transaksi pada shift yang sedang berjalan (hari ini, shift miliknya sendiri).

**Batasan:**
- Tidak dapat mengakses laporan keuangan keseluruhan atau lintas kasir.
- Tidak dapat mengelola data master (produk, kategori, stok, meja, promo).
- Tidak dapat melihat riwayat transaksi di luar shift miliknya sendiri.
- Tidak dapat mengubah atau membatalkan transaksi yang sudah dalam status `paid`.

---

## 3. Fitur Owner

### 3.1 Manajemen Produk

**Deskripsi:** Owner dapat mengelola seluruh menu/produk yang dijual di coffee shop.

**Fungsionalitas:**
- **Create:** Menambahkan produk baru dengan field: nama produk, kategori, harga jual, foto produk (upload), status aktif/nonaktif, dan stok awal.
- **Read:** Menampilkan daftar produk dengan filter berdasarkan kategori, status, dan pencarian nama.
- **Update:** Mengubah detail produk termasuk mengganti foto.
- **Delete (Soft Delete):** Produk yang dihapus tidak hilang dari database, hanya ditandai sebagai `deleted_at`. Produk yang sudah pernah masuk ke transaksi tidak akan kehilangan relasinya.
- **Status Aktif/Nonaktif:** Produk dengan status nonaktif tidak akan muncul di layar kasir saat membuat transaksi baru.

**Acceptance Criteria:**
- [ ] Owner dapat menambahkan produk baru dengan foto dan semua field wajib terisi.
- [ ] Produk dengan status nonaktif tidak muncul pada antarmuka kasir saat memilih produk.
- [ ] Soft delete berhasil menyembunyikan produk dari daftar aktif tanpa menghapus data di database.
- [ ] Foto produk berhasil diupload, disimpan di server, dan ditampilkan pada daftar produk.
- [ ] Validasi: nama produk dan harga tidak boleh kosong; harga harus berupa angka positif.

---

### 3.2 Manajemen Kategori Produk

**Deskripsi:** Owner dapat mengelola kategori untuk mengelompokkan produk (contoh: Kopi, Non-Kopi, Makanan, Snack).

**Fungsionalitas:**
- Create, Read, Update, Delete kategori.
- Kategori yang masih memiliki produk aktif tidak dapat dihapus sebelum produknya dipindahkan atau dinonaktifkan.

**Acceptance Criteria:**
- [ ] Owner dapat membuat, mengubah, dan menghapus kategori.
- [ ] Sistem menampilkan pesan error jika owner mencoba menghapus kategori yang masih memiliki produk.
- [ ] Daftar kategori tampil sebagai opsi filter di halaman manajemen produk.

---

### 3.3 Manajemen Stok

**Deskripsi:** Owner dapat memantau dan mengubah jumlah stok setiap produk serta melihat riwayat pergerakan stok secara lengkap.

**Fungsionalitas:**
- Melihat stok saat ini untuk setiap produk.
- Melakukan penyesuaian stok manual (tambah/kurang) dengan keterangan alasan (contoh: "Restock dari supplier", "Barang rusak").
- Setiap transaksi penjualan yang berhasil secara otomatis mengurangi stok produk yang terjual.
- Riwayat pergerakan stok mencatat: tanggal/waktu, jenis pergerakan (penjualan / penyesuaian manual), jumlah perubahan, stok sebelum, stok sesudah, dan referensi (ID transaksi atau keterangan manual).
- Filter riwayat stok berdasarkan produk dan rentang tanggal.

**Acceptance Criteria:**
- [ ] Owner dapat menambah atau mengurangi stok produk secara manual dengan keterangan.
- [ ] Setiap penjualan sukses mengurangi stok produk secara otomatis.
- [ ] Riwayat pergerakan stok menampilkan semua perubahan dengan informasi lengkap (sebelum, sesudah, alasan).
- [ ] Sistem menampilkan notifikasi atau penanda visual jika stok produk mencapai nol.

---

### 3.4 Manajemen Meja

**Deskripsi:** Owner dapat mengelola data meja yang tersedia di coffee shop.

**Fungsionalitas:**
- Create, Read, Update, Delete data meja (nomor meja / nama meja, kapasitas, keterangan).
- Meja yang sedang digunakan dalam transaksi aktif tidak dapat dihapus.

**Acceptance Criteria:**
- [ ] Owner dapat menambahkan, mengubah, dan menghapus data meja.
- [ ] Daftar meja yang aktif tampil sebagai pilihan saat kasir membuat transaksi baru.
- [ ] Sistem mencegah penghapusan meja yang sedang terkait dengan transaksi yang belum selesai.

---

### 3.5 Manajemen User Cashier

**Deskripsi:** Owner dapat mengelola akun kasir yang digunakan untuk login ke sistem.

**Fungsionalitas:**
- Create: Membuat akun kasir baru (nama lengkap, username, password, status aktif/nonaktif).
- Read: Melihat daftar semua akun kasir.
- Update: Mengubah data kasir termasuk reset password.
- Nonaktifkan: Menonaktifkan akun kasir tanpa menghapus riwayat transaksinya.
- Owner tidak dapat menghapus permanen akun kasir yang sudah memiliki riwayat transaksi.

**Acceptance Criteria:**
- [ ] Owner dapat membuat akun kasir baru dengan username unik.
- [ ] Akun kasir yang dinonaktifkan tidak dapat login ke sistem.
- [ ] Riwayat transaksi kasir tetap tersimpan meskipun akunnya dinonaktifkan.
- [ ] Password disimpan dalam bentuk hash (bcrypt), tidak pernah plain text.

---

### 3.6 Dashboard Laporan

**Deskripsi:** Owner memiliki dashboard terpusat yang menampilkan ringkasan performa bisnis secara visual dan terperinci.

**Fungsionalitas:**

**Ringkasan Revenue:**
- Revenue hari ini, minggu ini (Mon–Sun), dan bulan ini.
- Perbandingan revenue dengan periode sebelumnya (kemarin, minggu lalu, bulan lalu) dalam bentuk persentase naik/turun.
- Grafik tren revenue harian dalam 30 hari terakhir.

**Produk Terlaris:**
- Daftar 10 produk dengan kuantitas terjual terbanyak dalam periode yang dipilih (hari ini / minggu ini / bulan ini).
- Menampilkan nama produk, jumlah terjual, dan total revenue dari produk tersebut.

**Transaksi per Cashier:**
- Ringkasan jumlah transaksi dan total revenue yang dihasilkan oleh masing-masing kasir pada periode yang dipilih.

**Filter:**
- Semua laporan dapat difilter berdasarkan rentang tanggal kustom.

**Acceptance Criteria:**
- [ ] Dashboard menampilkan total revenue harian, mingguan, dan bulanan secara akurat.
- [ ] Grafik tren revenue harian tampil dan dapat dibedakan per periode.
- [ ] Daftar produk terlaris tampil dengan data kuantitas dan revenue yang benar.
- [ ] Laporan transaksi per cashier menampilkan data yang sesuai dengan filter tanggal yang dipilih.
- [ ] Semua data di dashboard hanya mencakup transaksi dengan status `paid`.

---

### 3.7 Manajemen Promo dan Diskon

**Deskripsi:** Owner dapat membuat dan mengelola promo yang dapat diterapkan kasir saat transaksi berlangsung.

**Fungsionalitas:**
- Create, Read, Update, Delete promo.
- Tipe diskon: **Persentase** (contoh: diskon 10%) atau **Nominal** (contoh: potongan Rp10.000).
- Pengaturan periode promo: tanggal mulai dan tanggal berakhir.
- Status promo: aktif / nonaktif (manual oleh owner, terlepas dari tanggal).
- Promo hanya muncul di layar kasir jika statusnya aktif DAN tanggal saat ini berada dalam periode promo.
- Satu transaksi hanya dapat menggunakan satu promo.

**Acceptance Criteria:**
- [ ] Owner dapat membuat promo tipe persentase maupun nominal dengan periode waktu.
- [ ] Promo yang sudah kadaluarsa (melewati tanggal berakhir) tidak muncul di layar kasir.
- [ ] Kalkulasi diskon pada transaksi akurat untuk kedua tipe promo.
- [ ] Owner dapat menonaktifkan promo secara manual kapan pun.

---

### 3.8 Export Laporan ke CSV

**Deskripsi:** Owner dapat mengunduh data laporan dalam format CSV untuk keperluan analisis lanjutan di luar sistem.

**Fungsionalitas:**
- Export daftar transaksi (dengan filter rentang tanggal) ke CSV.
- Export laporan produk terlaris ke CSV.
- Export riwayat pergerakan stok ke CSV.
- Setiap file CSV diberi nama dengan format yang menyertakan tanggal export (contoh: `transaksi_2026-03-24.csv`).

**Acceptance Criteria:**
- [ ] File CSV berhasil diunduh dengan data yang sesuai filter yang dipilih.
- [ ] CSV memiliki header kolom yang jelas dan data tersusun rapi.
- [ ] Export transaksi minimal mencakup kolom: ID transaksi, tanggal, kasir, meja, total, diskon, metode bayar, status.

---

## 4. Fitur Cashier

### 4.1 Manajemen Shift

**Deskripsi:** Kasir wajib membuka shift sebelum dapat memproses transaksi, dan menutup shift di akhir jam kerja.

**Fungsionalitas:**

**Buka Shift:**
- Kasir memasukkan jumlah uang modal kas awal (dalam Rupiah) saat membuka shift.
- Sistem mencatat waktu buka shift, nama kasir, dan jumlah modal kas.
- Hanya satu shift aktif yang dapat dimiliki oleh satu kasir pada satu waktu.

**Tutup Shift:**
- Kasir menutup shift dengan melihat ringkasan shift berisi: total transaksi, total pendapatan, daftar transaksi selama shift.
- Kasir memasukkan jumlah uang fisik di laci kas saat tutup shift.
- Sistem menghitung selisih antara (modal kas + pendapatan tunai) versus kas fisik yang dimasukkan.
- Setelah shift ditutup, kasir tidak dapat membuat transaksi baru hingga membuka shift baru.

**Acceptance Criteria:**
- [ ] Kasir tidak dapat mengakses halaman buat transaksi sebelum membuka shift.
- [ ] Sistem mencatat waktu buka shift dan modal kas awal secara akurat.
- [ ] Ringkasan tutup shift menampilkan total transaksi, total pendapatan, dan selisih kas dengan benar.
- [ ] Shift yang sudah ditutup tidak dapat dibuka atau diubah kembali.

---

### 4.2 Buat Transaksi Baru

**Deskripsi:** Kasir dapat membuat order baru untuk pelanggan dengan memilih meja dan produk yang dipesan.

**Fungsionalitas:**
- Kasir memilih nomor meja dari daftar meja yang tersedia.
- Kasir memilih produk dari daftar produk aktif yang dikelompokkan per kategori, dilengkapi dengan foto dan harga.
- Kasir dapat menambah, mengurangi, atau menghapus produk dalam satu transaksi.
- Sistem menghitung subtotal dan total otomatis.
- Kasir dapat menambahkan catatan pada transaksi (opsional).

**Acceptance Criteria:**
- [ ] Hanya produk dengan status aktif dan stok > 0 yang dapat dipilih.
- [ ] Subtotal dan total transaksi terhitung otomatis dan akurat setiap kali quantity berubah.
- [ ] Kasir dapat menambah atau mengurangi quantity produk langsung dari layar transaksi.
- [ ] Kasir dapat memilih meja yang tersedia sebelum checkout.

---

### 4.3 Apply Promo ke Transaksi

**Deskripsi:** Kasir dapat menerapkan promo aktif pada transaksi yang sedang dibuat.

**Fungsionalitas:**
- Sistem menampilkan daftar promo yang sedang aktif dan berlaku (berdasarkan tanggal hari ini).
- Kasir memilih satu promo untuk diterapkan ke transaksi.
- Sistem menghitung ulang total setelah diskon diterapkan.
- Kasir dapat membatalkan / mengganti promo yang sudah dipilih selama transaksi belum di-checkout.

**Acceptance Criteria:**
- [ ] Hanya promo aktif dan dalam periode berlaku yang tampil sebagai pilihan.
- [ ] Total transaksi setelah diskon terhitung benar untuk tipe persentase dan nominal.
- [ ] Kasir dapat membatalkan promo sebelum checkout dan total kembali ke nilai semula.
- [ ] Detail diskon (nama promo, nilai diskon) tampil jelas di ringkasan transaksi.

---

### 4.4 Checkout dengan Midtrans Snap

**Deskripsi:** Kasir memproses pembayaran transaksi melalui integrasi Midtrans Snap yang mendukung berbagai metode pembayaran.

**Fungsionalitas:**
- Kasir menekan tombol "Checkout" untuk memulai proses pembayaran.
- Sistem membuat order di Midtrans dan menampilkan pop-up Midtrans Snap kepada kasir/pelanggan.
- Midtrans Snap mendukung berbagai metode: kartu kredit/debit, transfer bank, e-wallet (GoPay, OVO, dll.), QRIS.
- Setelah pembayaran berhasil dikonfirmasi oleh Midtrans (via webhook), status transaksi berubah menjadi `paid` dan stok produk dikurangi secara otomatis.
- Jika pembayaran gagal atau dibatalkan, transaksi kembali ke status `pending` dan kasir dapat mencoba lagi.
- Sistem menampilkan struk digital ringkasan transaksi setelah pembayaran berhasil.

**Acceptance Criteria:**
- [ ] Pop-up Midtrans Snap berhasil muncul setelah kasir menekan tombol Checkout.
- [ ] Status transaksi berubah menjadi `paid` hanya setelah konfirmasi webhook dari Midtrans.
- [ ] Stok produk berkurang secara otomatis setelah transaksi berstatus `paid`.
- [ ] Transaksi gagal/batal tidak mengubah stok produk.
- [ ] Struk digital ringkasan transaksi tampil setelah pembayaran berhasil.

---

### 4.5 Riwayat Transaksi Shift Hari Ini

**Deskripsi:** Kasir dapat melihat daftar transaksi yang telah diproses selama shift yang sedang aktif.

**Fungsionalitas:**
- Menampilkan daftar transaksi milik kasir pada shift yang sedang berjalan.
- Setiap item menampilkan: nomor transaksi, waktu, nomor meja, total, dan status pembayaran.
- Kasir dapat melihat detail transaksi (daftar produk yang dibeli).

**Acceptance Criteria:**
- [ ] Daftar hanya menampilkan transaksi dari shift aktif kasir yang bersangkutan.
- [ ] Detail transaksi dapat dibuka dan menampilkan item produk beserta harga dengan benar.
- [ ] Transaksi dengan status `paid` dan `pending` keduanya ditampilkan dengan label status yang jelas.

---

## 5. Business Rules

Berikut adalah aturan bisnis yang wajib ditegakkan oleh sistem:

**Autentikasi & Keamanan**
- BR-01: Semua halaman sistem hanya dapat diakses oleh pengguna yang sudah login.
- BR-02: Kasir hanya dapat mengakses halaman yang sesuai dengan role-nya; akses ke halaman owner akan dialihkan ke halaman error 403.
- BR-03: Password disimpan menggunakan bcrypt; tidak boleh tersimpan dalam bentuk plain text.
- BR-04: Sesi login otomatis kadaluarsa setelah periode tidak aktif selama 8 jam.

**Shift**
- BR-05: Kasir wajib membuka shift terlebih dahulu sebelum dapat membuat transaksi baru. Sistem menolak pembuatan transaksi jika kasir tidak memiliki shift dengan status `open`. *(Baru diperkuat)*
- BR-06: Satu kasir hanya dapat memiliki satu shift aktif pada satu waktu.
- BR-07: Shift yang sudah ditutup (status `closed`) tidak dapat dibuka kembali atau dimodifikasi.

**Transaksi**
- BR-08: Transaksi hanya dapat dibuat jika kasir memiliki shift aktif.
- BR-09: Total transaksi setelah diskon tidak boleh bernilai negatif. Jika diskon nominal melebihi total, nilai minimum transaksi adalah Rp 0.
- BR-10: Satu transaksi hanya dapat menggunakan satu promo. Sistem menolak penerapan promo kedua jika promo sudah terpilih; kasir harus melepas promo yang aktif terlebih dahulu sebelum memilih promo lain. *(Baru diperkuat)*
- BR-11: Status transaksi hanya dapat berubah dari `pending` menjadi `paid` melalui konfirmasi webhook dari Midtrans — tidak dapat diubah secara manual oleh kasir atau owner.
- BR-12: Order yang sudah masuk status `checkout` (menunggu pembayaran Midtrans) tidak dapat diubah item-nya. Penambahan, pengurangan, maupun penghapusan item diblokir oleh sistem sejak tombol Checkout ditekan hingga transaksi selesai atau dibatalkan. *(Baru)*
- BR-13: Transaksi dengan status `paid` tidak dapat diubah, ditambah item, maupun dibatalkan dalam kondisi apa pun.

**Stok**
- BR-14: Pengurangan stok hanya terjadi setelah webhook konfirmasi pembayaran dari Midtrans diterima dan divalidasi oleh sistem. Stok tidak berkurang pada saat order dibuat maupun saat checkout diinisiasi. *(Baru diperkuat)*
- BR-15: Produk dengan stok 0 tidak dapat dipilih dalam transaksi baru (tampil sebagai nonaktif/habis di layar kasir).
- BR-16: Setiap perubahan stok (baik otomatis dari penjualan maupun manual dari owner) wajib dicatat di tabel riwayat stok.

**Produk & Promo**
- BR-17: Produk yang dihapus (soft delete) tetap tersimpan di database dan masih terhubung dengan riwayat transaksi lama.
- BR-18: Promo hanya aktif jika statusnya diset aktif oleh owner DAN tanggal hari ini berada dalam rentang tanggal mulai hingga tanggal berakhir promo.

---

## 6. Out of Scope

Fitur-fitur berikut tidak dibangun dalam versi 1.0 ini dan dapat dipertimbangkan untuk versi berikutnya:

| # | Fitur | Catatan |
|---|-------|---------|
| 1 | **Aplikasi Mobile (iOS/Android)** | Sistem berbasis web saja; tidak ada native app untuk iOS maupun Android. |
| 2 | **Multi-Outlet / Multi-Cabang** | Sistem dirancang untuk satu outlet tunggal; tidak ada manajemen lintas cabang. |
| 3 | **Loyalty Program dan Membership Pelanggan** | Tidak ada poin reward, kartu member, atau manajemen data pelanggan. |
| 4 | **Integrasi Hardware Kasir dan Printer Struk** | Tidak ada koneksi ke mesin kasir fisik, printer thermal, atau perangkat POS hardware lainnya. |
| 5 | **Manajemen Karyawan** | Manajemen HR seperti jadwal kerja, penggajian, dan absensi berada di luar scope. Sistem hanya mengelola akun user cashier untuk keperluan login. |
| 6 | **Reservasi Meja** | Tidak ada fitur booking atau reservasi meja oleh pelanggan, baik online maupun offline. |
| 7 | **Frontend / UI** | Proyek ini fokus pada pengembangan backend (API, business logic, database). Tampilan antarmuka pengguna tidak menjadi deliverable dalam scope ini. |

---

*Dokumen ini merupakan living document. Setiap perubahan scope harus didiskusikan dan disetujui sebelum diimplementasikan.*
