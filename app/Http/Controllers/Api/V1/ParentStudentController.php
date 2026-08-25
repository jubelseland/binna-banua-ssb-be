<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ParentStudentIndexRequest;
use App\Http\Requests\Api\V1\StoreParentStudentRequest;
use App\Http\Requests\Api\V1\UpdateParentStudentRequest;
use App\Http\Resources\ParentStudentResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\ParentStudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParentStudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private ParentStudentService $parentStudentService,
    ) {}

    public function index(ParentStudentIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $links = $this->parentStudentService->paginate($user, $request->validated());

        return $this->success(
            data: ParentStudentResource::collection($links)->resolve(),
            message: 'Data relasi orang tua dan siswa berhasil diambil',
            meta: [
                'current_page' => $links->currentPage(),
                'per_page' => $links->perPage(),
                'total' => $links->total(),
                'last_page' => $links->lastPage(),
            ],
            links: [
                'first' => $links->url(1),
                'last' => $links->url($links->lastPage()),
                'prev' => $links->previousPageUrl(),
                'next' => $links->nextPageUrl(),
            ],
        );
    }

    public function store(StoreParentStudentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $link = $this->parentStudentService->create($user, $request->validated());

        return $this->success(
            data: new ParentStudentResource($link),
            message: 'Relasi orang tua dan siswa berhasil dibuat',
            status: 201,
        );
    }

    public function update(UpdateParentStudentRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $link = $this->parentStudentService->update($user, $id, $request->validated());

        return $this->success(
            data: new ParentStudentResource($link),
            message: 'Relasi orang tua dan siswa berhasil diperbarui',
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->parentStudentService->delete($user, $id);

        return response()->json(null, 204);
    }

    public function sendCredentials(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->parentStudentService->sendCredentials($user, $id);

        return $this->success(
            data: [
                'parent_student' => new ParentStudentResource($result['link']),
                'credentials' => [
                    'login' => $result['login'],
                    'temporary_password' => $result['temporary_password'],
                ],
            ],
            message: 'Kredensial akun siswa dibuat untuk penggunaan lokal',
        );
    }
}
