<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PromotionPreviewRequest;
use App\Http\Requests\Api\V1\StorePromotionRequest;
use App\Http\Resources\SquadPromotionRunResource;
use App\Http\Resources\TrainingPeriodResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\PlayerPromotionService;
use Illuminate\Http\JsonResponse;

class AdminPromotionController extends Controller
{
    use ApiResponse;

    public function __construct(private PlayerPromotionService $promotions) {}

    public function preview(PromotionPreviewRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $preview = $this->promotions->preview($user, $request->validated());

        return $this->success([
            'training_period' => new TrainingPeriodResource($preview['training_period']),
            'items' => $preview['items'],
        ], 'Preview promosi berhasil dibuat', meta: $preview['summary']);
    }

    public function store(StorePromotionRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new SquadPromotionRunResource($this->promotions->promote($user, $request->validated())),
            'Promosi pemain berhasil dijalankan',
            201,
        );
    }
}
