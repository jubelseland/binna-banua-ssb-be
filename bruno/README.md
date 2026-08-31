# SIMS-SSB PWA API Collection

Collection ini hanya berisi kontrak API yang dikonsumsi satu PWA:

- 00-auth/ — login, actor context, logout, dan password reset.
- 10-student/ — seluruh endpoint Student PWA.
- 20-coach/ — seluruh endpoint Coach PWA, termasuk session attendance dan student leave review.
- 30-employee/ — seluruh endpoint Employee/Custom Role PWA.
- 90-shared/ — home, notifications, marketplace, dan push token.

Endpoint Platform Web, Web Tenant/Admin, public registration, dan Guardian tidak
termasuk collection ini.

## Cara pakai

1. Pilih environment local.
2. Isi login dan password. `activeActor` harus sesuai actor yang dimiliki akun
   (student, coach, atau employee); default local memakai akun `finance` sebagai
   `employee`.
3. Jalankan 00-auth/01-login; token disimpan ke environment variable `token`.
4. Jalankan request sesuai actor. Request actor-specific mengirim header
   X-Active-Actor sesuai domainnya.
5. Untuk Marketplace, isi `marketplaceActor` dengan `student` atau `coach` yang
   dimiliki akun sebelum menjalankan request Marketplace.
6. Isi UUID resource pada environment sebelum menjalankan request detail/mutation.

Semua URL menggunakan baseUrl + apiBasePath, default:
http://ssb.test/api/v1.

Payload attendance menggunakan multipart `latitude` dan `longitude`; tambahkan
file field `selfie` bila `attendance_settings.require_selfie=true`. Student QR
attendance hanya mengirim `qr_token`. Download raport menerima response file.
Marketplace hanya menggunakan order dan cancel buyer; tidak ada payment atau
pickup request.
