<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SquadMembershipIndexRequest;
use App\Http\Requests\Api\V1\StoreSquadMembershipRequest;
use App\Http\Requests\Api\V1\UpdateSquadMembershipRequest;
use App\Http\Resources\StudentSquadMembershipResource;
use App\Http\Traits\ApiResponse;
use App\Models\Squad;
use App\Models\Student;
use App\Models\User;
use App\Services\SquadMembershipService;
use Illuminate\Http\JsonResponse;

class AdminSquadMembershipController extends Controller
{
    use ApiResponse;

    public function __construct(private SquadMembershipService $memberships) {}

    public function index(SquadMembershipIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $memberships = $this->memberships->paginate($user, $request->validated());

        return $this->success(
            StudentSquadMembershipResource::collection($memberships)->resolve(),
            'Data membership squad berhasil diambil',
            meta: [
                'current_page' => $memberships->currentPage(),
                'per_page' => $memberships->perPage(),
                'total' => $memberships->total(),
                'last_page' => $memberships->lastPage(),
            ],
        );
    }

    public function store(StoreSquadMembershipRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $student = Student::query()->whereKey($data['student_id'])->first();
        $squad = Squad::query()->whereKey($data['squad_id'])->first();

        if ($student === null || $squad === null) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Siswa atau squad tidak ditemukan', 404);
        }

        return $this->success(
            new StudentSquadMembershipResource($this->memberships->assign($user, $student, $squad, $data)),
            'Siswa berhasil ditempatkan pada squad',
            201,
        );
    }

    public function update(UpdateSquadMembershipRequest $request, string $membership): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new StudentSquadMembershipResource($this->memberships->update($user, $membership, $request->validated())),
            'Membership squad berhasil diperbarui',
        );
    }
}
