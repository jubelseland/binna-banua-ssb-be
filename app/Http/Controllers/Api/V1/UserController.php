<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Requests\Api\V1\UserIndexRequest;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    public function __construct(
        private UserService $userService,
    ) {}

    public function index(UserIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $users = $this->userService->paginate($user, $request->validated());

        return $this->success(
            data: UserResource::collection($users)->resolve(),
            message: 'Data user berhasil diambil',
            meta: [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
            links: [
                'first' => $users->url(1),
                'last' => $users->url($users->lastPage()),
                'prev' => $users->previousPageUrl(),
                'next' => $users->nextPageUrl(),
            ],
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $createdUser = $this->userService->create($user, $request->validated());

        return $this->success(
            data: new UserResource($createdUser),
            message: 'User berhasil dibuat',
            status: 201,
        );
    }

    public function update(UpdateUserRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $updatedUser = $this->userService->update($user, $id, $request->validated());

        return $this->success(
            data: new UserResource($updatedUser),
            message: 'User berhasil diperbarui',
        );
    }

    public function deactivate(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $deactivatedUser = $this->userService->deactivate($user, $id);

        return $this->success(
            data: new UserResource($deactivatedUser),
            message: 'User berhasil dinonaktifkan',
        );
    }
}
