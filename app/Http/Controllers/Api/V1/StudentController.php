<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStudentRequest;
use App\Http\Requests\Api\V1\StudentIndexRequest;
use App\Http\Requests\Api\V1\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private StudentService $studentService,
    ) {}

    public function index(StudentIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $students = $this->studentService->paginate($user, $request->validated());

        return $this->success(
            data: StudentResource::collection($students)->resolve(),
            message: 'Data siswa berhasil diambil',
            meta: [
                'current_page' => $students->currentPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
                'last_page' => $students->lastPage(),
            ],
            links: [
                'first' => $students->url(1),
                'last' => $students->url($students->lastPage()),
                'prev' => $students->previousPageUrl(),
                'next' => $students->nextPageUrl(),
            ],
        );
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->studentService->create($user, $request->validated());

        return $this->success(
            data: new StudentResource($student),
            message: 'Siswa berhasil ditambahkan',
            status: 201,
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->studentService->getById($user, $id);

        return $this->success(
            data: new StudentResource($student),
            message: 'Data siswa berhasil diambil',
        );
    }

    public function update(UpdateStudentRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->studentService->update($user, $id, $request->validated());

        return $this->success(
            data: new StudentResource($student),
            message: 'Data siswa berhasil diperbarui',
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->studentService->delete($user, $id);

        return response()->json(null, 204);
    }
}
