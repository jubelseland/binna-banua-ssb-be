<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SkillAssessmentIndexRequest;
use App\Http\Requests\Api\V1\StoreSkillAssessmentRequest;
use App\Http\Requests\Api\V1\UpdateSkillAssessmentRequest;
use App\Http\Resources\SkillAssessmentResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\SkillAssessmentService;
use Illuminate\Http\JsonResponse;

class SkillAssessmentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private SkillAssessmentService $assessments,
    ) {}

    public function index(SkillAssessmentIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessments = $this->assessments->paginate($user, $request->validated());

        return $this->success(
            data: SkillAssessmentResource::collection($assessments)->resolve(),
            message: 'Data penilaian skill berhasil diambil',
            meta: [
                'current_page' => $assessments->currentPage(),
                'per_page' => $assessments->perPage(),
                'total' => $assessments->total(),
                'last_page' => $assessments->lastPage(),
            ],
            links: [
                'first' => $assessments->url(1),
                'last' => $assessments->url($assessments->lastPage()),
                'prev' => $assessments->previousPageUrl(),
                'next' => $assessments->nextPageUrl(),
            ],
        );
    }

    public function store(StoreSkillAssessmentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessment = $this->assessments->create($user, $request->validated());

        return $this->success(
            data: new SkillAssessmentResource($assessment),
            message: 'Penilaian skill berhasil dibuat',
            status: 201,
        );
    }

    public function update(UpdateSkillAssessmentRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessment = $this->assessments->update($user, $id, $request->validated());

        return $this->success(
            data: new SkillAssessmentResource($assessment),
            message: 'Penilaian skill berhasil diperbarui',
        );
    }
}
