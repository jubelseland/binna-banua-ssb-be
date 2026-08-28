---
paths:
  - 'app/Http/Controllers/Api/**'
---

# Api

## Auth is the API module template
API baru meniru Auth: Controller tipis, FormRequest, AuthService, UserRepositoryInterface, UserResource, envelope ApiResponse. Jangan query Eloquent di controller. Jangan tiru Filament Shop/Blog/HR.

## Copy Auth module for new API endpoints
New API modules must follow Auth: thin V1 controller, FormRequest, Service, repository interface bound in RepositoryServiceProvider, API Resource, ApiResponse envelope. Do not query Eloquent in controllers or copy Filament Shop/Blog/HR.

## Auth login contract

`POST /api/v1/auth/login` menerima `login` (username atau email) dan `password`. Field `device_name` dan `platform` sudah dihapus. Setiap login membuat token Sanctum biasa, sehingga login dari banyak device tetap bisa dilakukan tanpa modul manajemen session/device. Auth API hanya menyediakan logout untuk token aktif; tidak ada logout-all, daftar device, revoke device, atau FCM token endpoint.

## Endpoint mutasi yang berat wajib idempotent

API contract §2 mewajibkan idempotency untuk attendance scan, payment, order, pickup, dan promotion. Polanya sudah ada di `PlayerPromotionService`: request mengirim `idempotency_key`, service mencari run yang tersimpan lebih dulu, dan mengembalikan hasil lama alih-alih mengeksekusi ulang. Ikuti pola itu saat mengerjakan modul finance, marketplace, dan absensi scan.
