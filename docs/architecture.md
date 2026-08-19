# Arsitektur Backend — SIMS-SSB

Referensi wajib dibaca sebelum kontribusi kode. Selaras dengan `docs/API_CONTRACT_SIMS-SSB.md`.

## Dua dunia di repo ini

Repo ini **starter kit Filament**. Folder Shop / Blog / HR / `Team` ada agar panel admin bisa dipelajari (form, tabel, widget). Itu **bukan** domain SIMS dan **bukan** pola untuk API.

| Kode | Boleh ditiru? |
|---|---|
| `app/Filament/Resources/Shop`, `Blog`, `HR` | Hanya pola UI Filament. Jangan copy model, tabel, atau query-nya ke API. |
| Controller API `app/Http/Controllers/Api/V1` | Wajib Service-Repository. Template: `AuthController` + `AuthService` + `UserRepositoryInterface`. |
| Migrasi / model existing demo | Jangan dipakai sebagai skema SIMS. Skema hanya `docs/ERD_SIMS-SSB.md`. |

Kalau skill Laravel bilang “ikuti pola sibling yang sudah ada”: untuk **API SIMS**, abaikan sibling Filament demo. Ikuti dokumen ini.

## Pola API: Service-Repository

API **tidak** memakai pola "Controller/Resource langsung ke Eloquent". Lapisan eksplisit:

```
Route
 -> Controller           (Http/Controllers/Api/V1)   orkestrasi saja
 -> FormRequest           (Http/Requests)              validasi input
 -> Service                (Services)                   business logic
 -> Repository Interface  (Repositories/Contracts)     kontrak akses data
 -> Repository Eloquent   (Repositories/Eloquent)       implementasi query
 -> Model                  (Models)
 -> API Resource          (Http/Resources)              transformasi output
```

## Aturan Keras (ditegakkan CI, bukan sekadar konvensi)

1. **Controller dilarang** memanggil `Model::` atau Eloquent query builder secara langsung. Semua akses data lewat Service.
2. **Service dilarang** depend ke class Repository konkret (`EloquentStudentRepository`) — selalu depend ke interface (`StudentRepositoryInterface`), di-inject via constructor. Binding diatur di `RepositoryServiceProvider`.
3. **Validasi selalu** di Form Request class, tidak pernah inline `$request->validate()` di controller.
4. **Output selalu** lewat API Resource. Jangan `return response()->json($model)` mentah — berisiko expose kolom sensitif (mis. `password_hash`).
5. Response mengikuti envelope standar di `docs/API_CONTRACT_SIMS-SSB.md`. Pakai trait `app/Http/Traits/ApiResponse.php`. Jangan format response ad-hoc per controller.

## Contoh Minimal

```php
// app/Repositories/Contracts/StudentRepositoryInterface.php
interface StudentRepositoryInterface
{
    public function findByTenant(string $id): ?Student;
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;
}

// app/Repositories/Eloquent/EloquentStudentRepository.php
class EloquentStudentRepository implements StudentRepositoryInterface
{
    public function findByTenant(string $id): ?Student
    {
        return Student::where('tenant_id', tenant_id())->findOrFail($id);
    }
    // ...
}

// app/Services/StudentService.php
class StudentService
{
    public function __construct(
        private StudentRepositoryInterface $students
    ) {}

    public function getById(string $id): Student
    {
        return $this->students->findByTenant($id);
    }
}

// app/Http/Controllers/Api/V1/StudentController.php
class StudentController extends Controller
{
    public function __construct(private StudentService $service) {}

    public function show(string $id): JsonResponse
    {
        $student = $this->service->getById($id);
        return $this->success(new StudentResource($student));
    }
}
```

## Kenapa Pola Ini

- **Testable**: Service bisa di-unit-test dengan Repository di-mock, tanpa perlu database asli.
- **Siap multi-tenant (fase 2)**: Kalau nanti perlu data source berbeda (read-replica, caching layer), tinggal ganti implementasi Repository — Service & Controller tidak berubah sama sekali.
- **Konsisten:** developer dan AI mengikuti dokumen ini, bukan menebak dari Resource Filament demo.

## Filament (dua panel)

| Panel | Path | Fungsi |
|---|---|---|
| `admin` | `/admin` | Pengelola SaaS (platform). Sekarang masih demo Shop/Blog/HR. Jangan taruh CRUD lapangan SSB di sini. |
| `ssb` | `/app/{slug}` | Admin masing-masing SSB. Tenant = model `Tenant` (ERD), bukan demo `Team`. Tidak ada registrasi publik. Switcher tenant dimatikan di fase 1 (satu user = satu SSB). |

Hanya role `admin` yang aktif dan punya `tenant_id` boleh masuk panel `ssb`. Pelatih / orang tua / siswa memakai PWA + API.

Starter Shop/Blog/HR boleh tetap Eloquent. Jangan di-refactor massal. Jangan dijadikan contoh API.

Resource SIMS baru memakai **Filament native** untuk CRUD. Bukan salinan lapisan API (tidak ada FormRequest/API Resource/Repository di Filament). Service hanya untuk operasi domain yang sama dengan API.

| Di Filament | Pola |
|---|---|
| Tabel, search, filter, sort, infolist, create / edit / delete biasa | Native Filament + Eloquent. Scope `tenant_id` lewat tenancy panel / global scope di Model. |
| Generate tagihan, catat pelanggaran, checkout pembayaran, side effect (notifikasi, gateway) | **Wajib** Service yang dipakai API (`InvoiceService`, `ViolationService`, dll.). Jangan duplikasi aturan itu di `->action()`. |

Contoh: form siswa create/update = Resource Filament biasa. Tombol “generate tagihan bulan ini” memanggil `InvoiceService::generate(...)`. Endpoint API yang sama memanggil method itu juga.

Jangan memaksa Repository ke `table()->query()` — itu bertabrakan dengan filter/pagination Filament. Repository tetap milik lapisan API.
