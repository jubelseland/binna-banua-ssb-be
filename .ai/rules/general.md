---
paths:
  - phpunit.xml
---

# General

## Tests must not use local Postgres
Tes memakai sqlite :memory: di phpunit.xml. Jangan comment DB_CONNECTION sqlite — RefreshDatabase di Postgres `ssb` menghapus data seed lokal (login demo hilang).
