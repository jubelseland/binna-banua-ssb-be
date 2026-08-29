<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ScheduleExceptionIndexRequest;
use App\Http\Requests\Api\V1\StoreScheduleExceptionRequest;
use App\Http\Requests\Api\V1\UpdateScheduleExceptionRequest;
use App\Http\Resources\ScheduleExceptionResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\ScheduleExceptionService;
use Illuminate\Http\JsonResponse;

class AdminScheduleExceptionController extends Controller
{
    use ApiResponse;

    public function __construct(private ScheduleExceptionService $exceptions) {}

    public function index(ScheduleExceptionIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $exceptions = $this->exceptions->paginate($user, $request->validated());

        return $this->success(
            ScheduleExceptionResource::collection($exceptions)->resolve(),
            'Exception jadwal berhasil diambil',
            meta: [
                'current_page' => $exceptions->currentPage(),
                'per_page' => $exceptions->perPage(),
                'total' => $exceptions->total(),
                'last_page' => $exceptions->lastPage(),
            ],
        );
    }

    public function store(StoreScheduleExceptionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new ScheduleExceptionResource($this->exceptions->create($user, $request->validated())),
            'Exception jadwal berhasil diterapkan',
            201,
        );
    }

    public function update(UpdateScheduleExceptionRequest $request, string $exception): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new ScheduleExceptionResource($this->exceptions->update($user, $exception, $request->validated())),
            'Exception jadwal berhasil diperbarui',
        );
    }
}
