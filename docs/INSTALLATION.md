# Cara Memasang Source of Truth v3 ke Repository

## 1. Buat Git checkpoint dahulu

```bash
git add .
git commit -m "chore: checkpoint before SIMS SSB v3 docs replacement"
git tag pre-sims-ssb-v3-docs
```

## 2. Hapus/replace docs lama yang overlap

Setelah checkpoint, hapus current docs yang mendefinisikan PRD/ERD/Architecture/API/PWA/Role/Sprint lama. Git history tetap menyimpan versi tersebut.

Jangan simpan `legacy/old/v2` dalam current docs kecuali ada alasan legal/audit eksternal.

Explicit obsolete current docs:

- PRD lama;
- ERD lama;
- architecture lama;
- API contract lama;
- PWA contract lama;
- role/channel matrix lama;
- API audit inventory lama (nanti diganti hasil Phase 3–4);
- sprint refactor lama;
- `MARKETPLACE_PUBLIC_PICKUP_BRIEF.md`.

## 3. Copy struktur package ini ke `docs/`

Target:

```text
docs/
├── README.md
├── 00-product/
│   ├── PRD_SIMS-SSB.md
│   └── ROLE_CHANNEL_MATRIX.md
├── 01-architecture/
│   ├── architecture.md
│   └── ERD_SIMS-SSB.md
├── 02-contract/
│   ├── API_CONTRACT_SIMS-SSB.md
│   ├── PWA_API_CONTRACT_BY_ROLE_AND_MENU.md
│   └── WEB_MODULE_PERMISSION_MATRIX.md
├── 03-audit/
│   └── CODE_ALIGNMENT_AUDIT_TEMPLATE.md
└── 04-implementation/
    ├── REALIGNMENT_RUNBOOK.md
    ├── ALL_REALIGNMENT_PROMPTS.md
    └── prompts/
        └── PHASE_02 ... PHASE_13
```

`INSTALLATION.md` boleh disimpan di docs root atau dihapus setelah replacement selesai.

## 4. Commit docs-only replacement

```bash
git add docs
git commit -m "docs: replace SIMS SSB source of truth with v3 audit baseline"
```

## 5. Jalankan Phase 2

Gunakan prompt `04-implementation/prompts/PHASE_02_DOC_CONSISTENCY_AUDIT.md`.

Jangan audit code sebelum Phase 2 menyatakan docs CONSISTENT.

## 6. Sprint Lama

Sprint lama dianggap obsolete setelah docs v3 dipasang. Jangan lanjutkan task lama karena status `done`/`pending` lama tidak menentukan target baru.

Phase 3–12 adalah **realignment program**, bukan sprint produk baru.

Phase 13 baru membuat sprint/backlog baru dari remaining gap setelah repository aligned.
