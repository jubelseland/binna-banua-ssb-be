# PRD — SIMS-SSB
### Sistem Informasi Manajemen Sekolah Sepak Bola

**Versi:** 1.1 (Fase 1 / MVP) · **Status:** Locked · **Referensi:** `docs/API_CONTRACT_SIMS-SSB.md`, `docs/ERD_SIMS-SSB.md`

---

## 1. Ringkasan Produk

SIMS-SSB adalah sistem informasi berbasis web dan Progressive Web App (PWA) untuk membantu pengelola Sekolah Sepak Bola (SSB) menjalankan operasional harian secara terdigitalisasi — mulai dari manajemen siswa, jadwal, absensi, penilaian skill, pembayaran, hingga turnamen.

Fase awal (MVP) melayani satu SSB (single-tenant). Arsitektur sistem dirancang sejak awal agar siap diupgrade menjadi platform multi-tenant pada fase berikutnya, di mana beberapa SSB dapat menggunakan sistem yang sama sekaligus platform ini berfungsi sebagai direktori publik untuk membantu SSB promosi dan menjaring calon siswa baru (mirip pola AYO Indonesia), dengan kemungkinan kemitraan dengan Liga TopSkor (LTS) di fase lanjutan.

### 1.1 Tujuan Produk

- Membantu pengelola SSB mendigitalisasi proses administrasi yang sebelumnya manual.
- Memberikan visibilitas perkembangan anak kepada orang tua secara real-time.
- Menyediakan modul turnamen untuk kompetisi internal maupun partisipasi eksternal (mis. LTS).
- Membangun fondasi teknis siap diperluas ke multi-tenant & direktori publik.

### 1.2 Peran Pengguna & Platform

| Role | Platform | Alasan |
|---|---|---|
| Admin / Pengelola SSB | **Web** (Filament) | Tugas administratif berat (tagihan massal, laporan, data banyak sekaligus) — lebih nyaman di layar besar. |
| Pelatih | **PWA** | Kerja utamanya di lapangan — input absensi & skill assessment paling logis langsung dari HP saat sesi latihan berlangsung, bukan lewat web setelahnya. |
| Orang Tua | **PWA** | Akses cepat dari HP untuk memantau anak & membayar tagihan. |
| Siswa / Pemain | **PWA** | Melihat jadwal & progres skill sendiri. Punya login sendiri di semua kategori usia (lihat catatan Asumsi 7.6). |

---

## 2. Ruang Lingkup

### 2.1 Fase 1 — MVP (Single-Tenant)

Fokus: sistem manajemen operasional lengkap untuk satu SSB, dengan fondasi data yang sudah disiapkan (namun belum diaktifkan penuh) untuk kebutuhan fase 2.

### 2.2 Fase 2 — Multi-Tenant & Direktori Publik (di luar cakupan dokumen ini)

- Aktivasi multi-tenant penuh — banyak SSB mendaftar & memakai sistem secara independen.
- Halaman profil publik & direktori pencarian SSB untuk promosi dan akuisisi calon siswa.
- Model bisnis: kombinasi SaaS (langganan per SSB) dan komisi dari pendaftaran/transaksi siswa baru.
- Struktur kompetisi berjenjang dan kemungkinan integrasi data dengan Liga TopSkor (LTS).

*Fase 2 dicantumkan sebagai konteks agar keputusan arsitektur fase 1 selaras dengan arah jangka panjang produk — bukan bagian dari scope pengerjaan/estimasi fase ini.*

---

## 3. Fitur MVP (Fase 1)

### 3.1 Autentikasi & Manajemen Pengguna
- Login berbasis role (admin, pelatih, orang tua, siswa).
- Setiap data menyertakan kolom `tenant_id` sejak awal (meski bernilai satu SSB), untuk mempermudah migrasi ke multi-tenant.
- Reset password & manajemen akun oleh admin. Akun siswa dibuat oleh admin saat pendaftaran (bukan self-register), kredensial awal dikirim ke orang tua.

### 3.2 Manajemen Siswa & Pelatih
- CRUD data siswa: biodata, dokumen, kelompok/kategori usia (KU).
- CRUD data pelatih: biodata, spesialisasi, penugasan kelompok.
- Pengelompokan siswa berdasarkan batch/kelompok usia.

### 3.3 Jadwal & Absensi
- Admin/pelatih membuat jadwal latihan per kelompok.
- Pelatih input absensi kehadiran siswa per sesi (dari PWA).
- Riwayat kehadiran dapat dilihat orang tua & admin.

### 3.4 Penilaian & Perkembangan Skill
- Pelatih input penilaian skill siswa berdasarkan kurikulum SSB (teknik, fisik, taktik, mental).
- Riwayat perkembangan skill dapat dipantau dari waktu ke waktu oleh orang tua & siswa.

### 3.5 Pelanggaran & Pembinaan Disiplin

Mencatat dan menindaklanjuti perilaku bermasalah siswa (indisipliner maupun bullying) secara terstruktur, sebagai bagian dari pembinaan karakter.

| Aspek | Ketentuan |
|---|---|
| Kategori pelanggaran | Indisipliner, bullying/perundungan, pelanggaran etika & sportivitas (dapat dikustomisasi admin). |
| Tingkat keparahan | Ringan / Sedang / Berat. |
| Kasus bullying | Pelaku dan korban dicatat terpisah agar penanganan berbeda (pendampingan korban vs sanksi pelaku). |
| Tindak lanjut | Teguran lisan, teguran tertulis, skorsing latihan, pemanggilan orang tua; status dalam_proses / selesai. |
| Notifikasi | Orang tua menerima notifikasi saat ada pencatatan pelanggaran terkait anaknya. |
| Hak akses | Admin & pelatih terkait: input & lihat. Orang tua: hanya data anak sendiri. **Siswa: tidak ada akses sama sekali, di semua kategori usia.** |
| Visibilitas | Privat penuh, tidak pernah ditampilkan di bagian publik/showcase. |

### 3.6 Pembayaran
- Generate tagihan bulanan (SPP) otomatis per siswa.
- Integrasi payment gateway online (Midtrans/Xendit) — VA, e-wallet, QRIS.
- Log transaksi terpisah dari status tagihan untuk audit/rekonsiliasi.
- Riwayat pembayaran diakses admin & orang tua.

### 3.7 Turnamen (Sederhana)
- Admin membuat event turnamen: nama, lokasi, tanggal, kategori usia.
- Assign siswa/tim yang mengikuti turnamen.
- Input hasil pertandingan & ringkasan hasil setelah event selesai.
- Orang tua & siswa melihat riwayat turnamen & hasilnya.

*Struktur data dirancang agar dapat diperluas ke format kompetisi berjenjang (zona → nasional) dan kemungkinan integrasi eksternal, tanpa migrasi skema besar.*

### 3.8 Notifikasi
- In-app untuk pengumuman, tagihan, dan hasil turnamen.
- WhatsApp API (pihak ketiga) untuk informasi penting ke orang tua.

### 3.9 PWA Orang Tua & Siswa
- Installable dari browser, mendukung notifikasi push.
- Akses: jadwal, absensi, perkembangan skill, tagihan & pembayaran, riwayat turnamen.

---

## 4. Fitur Nice-to-Have (Non-MVP)

- Export laporan ke PDF/Excel.
- Galeri foto/dokumentasi kegiatan.
- Dashboard analitik lanjutan untuk admin.

*Dapat dipertimbangkan masuk MVP+ (menyusul segera setelah rilis awal) sesuai prioritas dan waktu.*

---

## 5. Kebutuhan Non-Fungsional

| Aspek | Ketentuan |
|---|---|
| Keamanan data | Data pribadi siswa (termasuk data pelanggaran) dienkripsi & dibatasi aksesnya sesuai role. |
| Skalabilitas | `tenant_id` sejak awal agar migrasi ke multi-tenant tidak perlu restrukturisasi besar. |
| Ketersediaan | Target uptime > 99% pada jam operasional SSB. |
| Kompatibilitas | PWA berjalan baik di Android & iOS versi umum. |
| Performa | Waktu muat halaman utama < 3 detik pada koneksi 4G standar. |

---

## 6. Tumpukan Teknologi

| Layer | Teknologi |
|---|---|
| Backend | Laravel + Filament (admin panel) |
| Database | PostgreSQL |
| Frontend PWA | Next.js |
| Payment Gateway | Midtrans / Xendit |
| Penyimpanan File | S3-compatible object storage |
| Notifikasi | WhatsApp Business API (pihak ketiga) |

---

## 7. Asumsi & Batasan

1. Sistem fase 1 melayani satu SSB (single-tenant); dukungan multi-SSB baru diaktifkan pada fase 2.
2. Modul turnamen fase 1 bersifat pencatatan sederhana, belum mencakup bracket otomatis atau integrasi langsung ke Liga TopSkor.
3. Client bertanggung jawab menyediakan akun merchant payment gateway dan akun WhatsApp Business API.
4. Biaya transaksi payment gateway (± 0.7–2.9%) adalah biaya operasional client, di luar biaya pengembangan.
5. Siswa tidak memiliki akses langsung ke data pelanggaran pribadinya; komunikasi terkait hal ini dilakukan melalui orang tua.
6. **Akun siswa** dibuat oleh admin saat pendaftaran (bukan self-register), berlaku untuk semua kategori usia. Kredensial awal dikirim ke orang tua. Untuk siswa usia sangat muda, UX login yang lebih sederhana (mis. PIN) dapat dipertimbangkan saat tahap wireframe/UI, tanpa mengubah skema data.
7. **Pelatih** menggunakan PWA sebagai platform utama (bukan Filament Web), karena aktivitas input absensi/skill assessment terjadi di lapangan.

---

## 8. Lampiran — Peta Fitur per Role

| Modul | Admin | Pelatih | Orang Tua | Siswa |
|---|---|---|---|---|
| Manajemen Siswa & Pelatih | Kelola penuh | Lihat | - | - |
| Jadwal Latihan | Kelola | Kelola & lihat | Lihat | Lihat |
| Absensi | Lihat | Input | Lihat (anak) | Lihat (diri) |
| Penilaian Skill | Lihat | Input | Lihat (anak) | Lihat (diri) |
| Pelanggaran & Disiplin | Kelola penuh | Input | Lihat (anak) | Tidak ada akses |
| Pembayaran | Kelola | - | Bayar & lihat | - |
| Turnamen | Kelola penuh | Input hasil | Lihat | Lihat |
| Notifikasi | Kirim | Kirim (terbatas) | Terima | Terima |

---

*— Akhir dokumen —*
