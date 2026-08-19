---
paths:
  - 'app/Providers/Filament/**'
---

# Filament

## Panel ssb vs admin
Panel id `ssb` dipakai admin masing-masing SSB; URL-nya `/app/{slug}` (`path('app')`, bukan `/ssb`). Panel `admin` (`/admin`) untuk pengelola SaaS/platform — jangan taruh CRUD lapangan di sana. Hanya UserRole::Admin aktif + tenant_id yang boleh canAccessPanel('ssb'). Tenant = `Tenant`, tanpa registrasi, `tenantSwitcher(false)` di fase 1.
