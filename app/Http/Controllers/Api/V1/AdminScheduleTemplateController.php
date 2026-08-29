<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ScheduleTemplateIndexRequest;
use App\Http\Requests\Api\V1\StoreScheduleTemplateRequest;
use App\Http\Requests\Api\V1\UpdateScheduleTemplateRequest;
use App\Http\Resources\TrainingScheduleTemplateResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\ScheduleTemplateService;
use Illuminate\Http\JsonResponse;

class AdminScheduleTemplateController extends Controller
{
    use ApiResponse;

    public function __construct(private ScheduleTemplateService $templates) {}

    public function index(ScheduleTemplateIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $templates = $this->templates->paginate($user, $request->validated());

        return $this->success(
            TrainingScheduleTemplateResource::collection($templates)->resolve(),
            'Template jadwal berhasil diambil',
            meta: [
                'current_page' => $templates->currentPage(),
                'per_page' => $templates->perPage(),
                'total' => $templates->total(),
                'last_page' => $templates->lastPage(),
            ],
        );
    }

    public function store(StoreScheduleTemplateRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new TrainingScheduleTemplateResource($this->templates->create($user, $request->validated())),
            'Template jadwal berhasil dibuat',
            201,
        );
    }

    public function update(UpdateScheduleTemplateRequest $request, string $template): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new TrainingScheduleTemplateResource($this->templates->update($user, $template, $request->validated())),
            'Template jadwal berhasil diperbarui',
        );
    }
}
