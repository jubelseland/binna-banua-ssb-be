---
paths:
  - 'app/Filament/App/**'
---

# App

## Filament native CRUD, Service for heavy logic
Resource SIMS di panel ssb: CRUD, search, filter, sort pakai native Filament (form/table Eloquent + tenant scope). Jangan bungkus create/update/delete biasa ke Service. Service hanya untuk logic berat yang juga dipakai API: generate tagihan, catat pelanggaran, checkout pembayaran, side effect. Repository tidak masuk table()->query().
