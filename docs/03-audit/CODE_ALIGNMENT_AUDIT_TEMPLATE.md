# Code Alignment Audit — Template

**Status:** Diisi oleh AI Agent pada Phase 3–4.  
**Rule:** Docs final adalah source of truth. Code existing bukan source of truth.

## 1. Executive Summary

- Total domain diperiksa:
- KEEP:
- MODIFY:
- DELETE:
- REBUILD:
- Blocker:

## 2. Classification

Gunakan hanya:

- `KEEP`: sudah sesuai docs final.
- `MODIFY`: konsep benar tetapi field/relation/behavior berubah.
- `DELETE`: domain/file tidak ada lagi pada docs final.
- `REBUILD`: nama/fitur masih ada tetapi implementasi lama terlalu berbeda untuk ditambal aman.

## 3. Domain Matrix

| Domain | Current Implementation | Target Docs | Action | Reason | Dependencies |
|---|---|---|---|---|---|

## 4. Database/Migration Inventory

| File | Table/Change | Action | Replacement | Dependency/Order |
|---|---|---|---|---|

## 5. Runtime File Inventory

### Models

| File | Action | Reason |
|---|---|---|

### Controllers / Actions / Services / Repositories

| File | Action | Reason |
|---|---|---|

### Form Requests / Resources / Policies

| File | Action | Reason |
|---|---|---|

### Routes

| Route | Consumer | Action | Target Contract |
|---|---|---|---|

### Filament/Web

| File/Resource/Page | Action | Target Module/Permission |
|---|---|---|

### PWA/API Consumers

| Consumer | Current Endpoint | Target Endpoint | Action |
|---|---|---|---|

### Seeders / Factories

| File | Action | Reason |
|---|---|---|

### Tests

| File | Action | Target Test |
|---|---|---|

## 6. Explicit Legacy Search

Record every reference to:

```text
player_registrations
registration_documents
age_groups
schedule_exceptions
assessment_templates
assessment_criteria
player_assessments
player_assessment_scores
tournament_periods
tournament_results
tournament_schedules
tournament_training_sessions
partner_hospitals
partner_clinics
marketplace_variants
pickup_locations
location_stocks
stock_movements
marketplace_payments
pickup_confirmations
face_matching
admin_staff/admin_finance/admin_operations/admin_health/admin_tournament as fixed system roles
```

## 7. Execution Order Proposal

Agent harus mengusulkan dependency-safe order, tetapi **tidak membuat sprint baru** pada Phase 3–4.

## 8. No-Change Requirement

Phase 3–4 adalah audit-only. Jangan modify code sampai Phase 5 disetujui.
