<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStudentGuardianRequest;
use App\Http\Requests\Api\V1\UpdateStudentGuardianRequest;
use App\Http\Resources\StudentGuardianResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentGuardianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentGuardianController extends Controller
{
    use ApiResponse;

    public function __construct(private StudentGuardianService $guardians) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            StudentGuardianResource::collection($this->guardians->listForStudent($user))->resolve(),
            'Kontak wali berhasil diambil',
        );
    }

    public function update(UpdateStudentGuardianRequest $request, string $guardian): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new StudentGuardianResource($this->guardians->updateForStudent($user, $guardian, $request->validated())),
            'Kontak wali berhasil diperbarui',
        );
    }

    public function adminIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            StudentGuardianResource::collection($this->guardians->listForAdmin($user, $request->string('student_id')->toString() ?: null))->resolve(),
            'Data kontak wali berhasil diambil',
        );
    }

    public function store(StoreStudentGuardianRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new StudentGuardianResource($this->guardians->createForAdmin($user, $request->validated())),
            'Kontak wali berhasil ditambahkan',
            201,
        );
    }

    public function adminUpdate(UpdateStudentGuardianRequest $request, string $guardian): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new StudentGuardianResource($this->guardians->updateForAdmin($user, $guardian, $request->validated())),
            'Kontak wali berhasil diperbarui',
        );
    }

    public function destroy(Request $request, string $guardian): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->guardians->deleteForAdmin($user, $guardian);

        return response()->json(null, 204);
    }
}
