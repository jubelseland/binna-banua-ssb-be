<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreViolationRequest;
use App\Http\Requests\Api\V1\UpdateViolationRequest;
use App\Http\Requests\Api\V1\ViolationIndexRequest;
use App\Http\Resources\ViolationResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\ViolationService;
use Illuminate\Http\JsonResponse;

class ViolationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private ViolationService $violations,
    ) {}

    public function index(ViolationIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === UserRole::OrangTua) {
            $user->loadMissing('children:id');
        }

        $violations = $this->violations->paginate($user, $request->validated());

        return $this->success(
            data: ViolationResource::collection($violations)->resolve(),
            message: 'Data pelanggaran berhasil diambil',
            meta: [
                'current_page' => $violations->currentPage(),
                'per_page' => $violations->perPage(),
                'total' => $violations->total(),
                'last_page' => $violations->lastPage(),
            ],
            links: [
                'first' => $violations->url(1),
                'last' => $violations->url($violations->lastPage()),
                'prev' => $violations->previousPageUrl(),
                'next' => $violations->nextPageUrl(),
            ],
        );
    }

    public function store(StoreViolationRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $violation = $this->violations->create($user, $request->validated());

        return $this->success(
            data: new ViolationResource($violation),
            message: 'Pelanggaran berhasil dicatat',
            status: 201,
        );
    }

    public function update(UpdateViolationRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $violation = $this->violations->update($user, $id, $request->validated());

        return $this->success(
            data: new ViolationResource($violation),
            message: 'Tindak lanjut pelanggaran berhasil diperbarui',
        );
    }
}
