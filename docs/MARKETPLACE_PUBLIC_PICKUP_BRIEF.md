# Brief Future Feature — Marketplace Publik dengan Booking Pickup

**Status:** Future feature / disiapkan saja  
**Status implementasi:** Tidak aktif pada fase utama SIMS-SSB  
**Referensi:** `docs/PRD_SIMS-SSB.md`, `docs/ERD_SIMS-SSB.md`, `docs/API_CONTRACT_SIMS-SSB.md`

---

## 1. Ringkasan

Marketplace publik adalah etalase merchandise atau produk SSB yang dapat dilihat masyarakat melalui landing page. Pengguna dapat memeriksa ketersediaan produk dan membuat booking order, tetapi tidak ada pengiriman.

Pengguna harus datang langsung ke lokasi pickup yang dipilih, seperti lapak terdekat atau SSB Bina Banua, untuk mengambil pesanan.

Marketplace publik bukan marketplace e-commerce dengan kurir. Konsepnya adalah:

```text
lihat produk → booking/reservasi → bayar sesuai kebijakan
→ datang ke lokasi pickup → tunjukkan kode order → ambil barang
```

## 2. Hubungan dengan Marketplace PWA

Marketplace PWA fase utama digunakan oleh:

- Siswa.
- Pelatih.

Marketplace publik kelak menggunakan katalog dan stok yang sama, tetapi memiliki sumber order berbeda:

| Sumber | User | Status |
|---|---|---|
| `pwa` | Siswa/pelatih login | Fase utama |
| `public` | Masyarakat/guest atau user terhubung | Future feature |

Domain order, stock, payment, dan pickup sebaiknya dirancang agar mendukung kedua sumber tersebut tanpa membuat sistem marketplace terpisah.

## 3. Tujuan

- Membuat produk SSB mudah ditemukan masyarakat.
- Menampilkan ketersediaan produk berdasarkan lokasi pickup.
- Mengurangi transaksi manual melalui chat.
- Memastikan stok tidak dipesan melebihi ketersediaan.
- Menyediakan kode booking yang dapat diverifikasi di lokasi.
- Tidak menambah kompleksitas kurir dan pengiriman.

## 4. Scope Future Feature

### 4.1 Landing Page Publik

Pengunjung dapat:

- Melihat kategori produk.
- Melihat daftar produk.
- Melihat detail produk.
- Melihat foto, harga, ukuran, dan varian.
- Melihat status ketersediaan.
- Memilih lokasi pickup.
- Membuat booking order.
- Melihat instruksi pickup.

### 4.2 Booking Order

Pengguna mengisi:

- Nama pemesan.
- Nomor telepon.
- Email opsional.
- Produk dan varian.
- Quantity.
- Lokasi pickup.
- Waktu pickup atau batas pengambilan.
- Catatan.

Public order tidak otomatis membuat akun orang tua. Jika pemesan merupakan siswa/pelatih yang sudah login, order dapat dikaitkan ke `buyer_user_id`. Jika guest, order cukup menyimpan identitas kontak dan booking code.

### 4.3 Pickup

Petugas melihat order dan melakukan verifikasi dengan:

- Nomor order.
- QR code.
- Booking code.
- Nomor telepon pemesan.

Setelah barang diserahkan, order menjadi `picked_up` atau `completed`.

## 5. Status Order

Status yang disarankan:

- `pending_reservation`
- `awaiting_payment`
- `paid`
- `preparing`
- `ready_for_pickup`
- `picked_up`
- `expired`
- `cancelled`
- `refunded`

Jika kebijakan bisnis memilih pembayaran di lokasi, status `awaiting_payment` dapat diteruskan ke `ready_for_pickup` dengan penanda `payment_on_pickup`.

## 6. Lokasi Pickup dan Stok

### 6.1 `pickup_locations`

Lokasi dapat berupa:

- SSB Bina Banua.
- Lapak resmi terdekat.
- Event/turnamen tertentu.

Data lokasi:

- Nama lokasi.
- Alamat.
- Koordinat.
- Nomor kontak.
- Jam operasional.
- Instruksi pickup.
- Status aktif.

### 6.2 Stok per Lokasi

Jika produk dijual di beberapa lapak, stok harus disimpan per lokasi. Jangan hanya menyimpan satu angka stok global.

Konsep:

```text
product_variant
  └── location_stock
        ├── SSB Bina Banua: 10
        ├── Lapak A: 4
        └── Lapak B: 0
```

Status ketersediaan yang ditampilkan ke publik sebaiknya:

- Tersedia.
- Stok terbatas.
- Habis.

Jumlah stok detail dapat disembunyikan bila dianggap sensitif.

## 7. Reservasi Stok

Sistem harus menghindari overselling.

Flow yang disarankan:

1. Pengguna memilih produk dan lokasi.
2. Sistem memeriksa stok lokasi.
3. Sistem membuat reservasi sementara.
4. Stok berstatus reserved.
5. Pengguna menyelesaikan pembayaran bila diwajibkan.
6. Order menjadi paid/ready for pickup.
7. Jika waktu habis, reservasi dibatalkan dan stok dikembalikan.

Field yang perlu disiapkan:

- `reserved_quantity`
- `reservation_expires_at`
- `stock_movement_type`
- `source_order_id`

## 8. Pembayaran

Kebijakan pembayaran belum dikunci. Pilihan yang perlu dipertimbangkan:

1. Wajib bayar online saat booking.
2. Booking dulu, bayar saat pickup.
3. Pilihan online atau pickup.

Rekomendasi awal: untuk produk terbatas, pembayaran online atau deposit diperlukan agar reservasi tidak banyak dibatalkan. Untuk produk stok besar, pembayaran di lokasi dapat dipertimbangkan.

Payment marketplace harus dipisahkan dari tagihan siswa meskipun provider yang digunakan sama.

## 9. Data yang Disiapkan sejak Awal

Tabel/domain yang sebaiknya mendukung future public marketplace:

- `marketplace_categories`
- `marketplace_products`
- `marketplace_variants`
- `pickup_locations`
- `location_stocks`
- `stock_movements`
- `marketplace_orders`
- `marketplace_order_items`
- `marketplace_payments`
- `pickup_confirmations`

Field penting pada `marketplace_orders`:

- `tenant_id`
- `order_number`
- `buyer_user_id` nullable
- `buyer_name`
- `buyer_phone`
- `buyer_email` nullable
- `source` (`pwa`/`public`)
- `pickup_location_id`
- `total_amount`
- `status`
- `payment_method`
- `expires_at`
- `picked_up_at`
- `notes`

`buyer_user_id` nullable karena public booking dapat dilakukan oleh guest. Tidak diperlukan tabel akun orang tua.

## 10. API Future Draft

### Public Catalog

```text
GET /api/v1/public/marketplace/categories
GET /api/v1/public/marketplace/products
GET /api/v1/public/marketplace/products/{product}
GET /api/v1/public/marketplace/pickup-locations
GET /api/v1/public/marketplace/availability
```

### Public Booking

```text
POST /api/v1/public/marketplace/orders
GET  /api/v1/public/marketplace/orders/{order}/status
GET  /api/v1/public/marketplace/orders/{order}/pickup-code
POST /api/v1/public/marketplace/orders/{order}/payment
```

### Admin/Petugas

```text
GET   /api/v1/staff/marketplace/orders
PATCH /api/v1/staff/marketplace/orders/{order}/status
POST  /api/v1/staff/marketplace/orders/{order}/verify-pickup
GET   /api/v1/admin/marketplace/stock
POST  /api/v1/admin/marketplace/stock-adjustments
```

Endpoint ini belum boleh diaktifkan sebelum flow guest, pembayaran, reservasi, refund, dan pickup disetujui.

## 11. Aturan Keamanan

- Public endpoint wajib rate limited.
- Nomor telepon wajib divalidasi.
- Booking code harus sulit ditebak.
- Status order tidak boleh diubah bebas oleh client.
- Pickup hanya dapat diselesaikan petugas berpermission.
- QR/code harus memiliki expiry atau status one-time use.
- Stok di-reserve dalam transaksi database.
- Pembayaran memakai idempotency key.
- Callback provider wajib memverifikasi signature.
- Data guest hanya dapat melihat order melalui order key yang aman.

## 12. Non-Goals

- Kurir.
- Ongkos kirim.
- Alamat pengiriman.
- Delivery tracking.
- Dropship.
- Marketplace multi-vendor.
- Sistem komisi lapak pada fase awal.
- Akun orang tua.

## 13. Syarat Aktivasi

Marketplace publik baru diaktifkan setelah tersedia:

1. Daftar lokasi pickup.
2. Stok per lokasi.
3. Kebijakan pembayaran.
4. Kebijakan refund dan pembatalan.
5. Durasi reservasi.
6. Petugas pickup.
7. Format booking code.
8. Mekanisme verifikasi nomor telepon.
9. Kebijakan data guest.
10. UAT stok, pembayaran, expiry, dan pickup.

---

*Brief ini hanya menyiapkan arah future feature. Marketplace publik tidak termasuk implementasi fase utama dan tidak muncul pada landing page maupun API v1 aktif sebelum diaktifkan secara resmi.*
