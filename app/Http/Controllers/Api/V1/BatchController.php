<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BatchIndexRequest;
use App\Http\Requests\Api\V1\StoreBatchRequest;
use App\Http\Requests\Api\V1\UpdateBatchRequest;
use App\Http\Resources\BatchResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\BatchService;
use Illuminate\Http\JsonResponse;

class BatchController extends Controller
{
    use ApiResponse;

    public function __construct(
        private BatchService $batchService,
    ) {}

    public function index(BatchIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $batches = $this->batchService->paginate($user, $request->validated());

        return $this->success(
            data: BatchResource::collection($batches)->resolve(),
            message: 'Data kelompok latihan berhasil diambil',
            meta: [
                'current_page' => $batches->currentPage(),
                'per_page' => $batches->perPage(),
                'total' => $batches->total(),
                'last_page' => $batches->lastPage(),
            ],
            links: [
                'first' => $batches->url(1),
                'last' => $batches->url($batches->lastPage()),
                'prev' => $batches->previousPageUrl(),
                'next' => $batches->nextPageUrl(),
            ],
        );
    }

    public function store(StoreBatchRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $batch = $this->batchService->create($user, $request->validated());

        return $this->success(
            data: new BatchResource($batch),
            message: 'Kelompok latihan berhasil dibuat',
            status: 201,
        );
    }

    public function update(UpdateBatchRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $batch = $this->batchService->update($user, $id, $request->validated());

        return $this->success(
            data: new BatchResource($batch),
            message: 'Kelompok latihan berhasil diperbarui',
        );
    }
}
