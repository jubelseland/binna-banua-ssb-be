<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreDomainStudentRequest;
use App\Http\Requests\Api\V1\StudentIndexRequest;
use App\Http\Requests\Api\V1\UpdateDomainStudentRequest;
use App\Http\Resources\StudentResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminStudentController extends Controller
{
    use ApiResponse;

    public function __construct(private StudentService $students) {}

    public function index(StudentIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $students = $this->students->paginate($user, $request->validated());

        return $this->success(
            StudentResource::collection($students)->resolve(),
            'Data siswa berhasil diambil',
            meta: [
                'current_page' => $students->currentPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
                'last_page' => $students->lastPage(),
            ],
        );
    }

    public function store(StoreDomainStudentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new StudentResource($this->students->createDomain($user, $request->validated())), 'Siswa berhasil ditambahkan', 201);
    }

    public function show(Request $request, string $student): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new StudentResource($this->students->findDomain($user, $student)), 'Data siswa berhasil diambil');
    }

    public function update(UpdateDomainStudentRequest $request, string $student): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new StudentResource($this->students->updateDomain($user, $student, $request->validated())), 'Data siswa berhasil diperbarui');
    }

    public function destroy(Request $request, string $student): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->students->delete($user, $student);

        return response()->json(null, 204);
    }
}
