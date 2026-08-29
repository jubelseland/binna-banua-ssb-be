<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ConvertPlayerRegistrationRequest;
use App\Http\Requests\Api\V1\PlayerRegistrationIndexRequest;
use App\Http\Requests\Api\V1\UpdatePlayerRegistrationStatusRequest;
use App\Http\Requests\Api\V1\VerifyRegistrationDocumentRequest;
use App\Http\Resources\PlayerRegistrationResource;
use App\Http\Resources\RegistrationDocumentResource;
use App\Http\Resources\StudentResource;
use App\Http\Resources\UserResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\PlayerRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPlayerRegistrationController extends Controller
{
    use ApiResponse;

    public function __construct(private PlayerRegistrationService $registrations) {}

    public function index(PlayerRegistrationIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $registrations = $this->registrations->paginate($user, $request->validated());

        return $this->success(
            PlayerRegistrationResource::collection($registrations)->resolve(),
            'Data pendaftaran pemain berhasil diambil',
            meta: [
                'current_page' => $registrations->currentPage(),
                'per_page' => $registrations->perPage(),
                'total' => $registrations->total(),
                'last_page' => $registrations->lastPage(),
            ],
        );
    }

    public function show(Request $request, string $registration): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new PlayerRegistrationResource($this->registrations->show($user, $registration)), 'Detail pendaftaran pemain berhasil diambil');
    }

    public function updateStatus(UpdatePlayerRegistrationStatusRequest $request, string $registration): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new PlayerRegistrationResource($this->registrations->updateStatus($user, $registration, $request->validated())),
            'Status pendaftaran berhasil diperbarui',
        );
    }

    public function verifyDocument(VerifyRegistrationDocumentRequest $request, string $registration, string $document): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new RegistrationDocumentResource($this->registrations->verifyDocument($user, $registration, $document, $request->validated())),
            'Status dokumen berhasil diperbarui',
        );
    }

    public function convert(ConvertPlayerRegistrationRequest $request, string $registration): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->registrations->convert($user, $registration, $request->validated('batch_id'), $request->validated('player_number'));

        return $this->success([
            'registration' => new PlayerRegistrationResource($result['registration']),
            'student' => new StudentResource($result['student']),
            'account' => new UserResource($result['user']),
            'activation_token' => $result['activation_token'],
            'activation_expires_at' => $result['activation_expires_at'],
        ], 'Pendaftaran berhasil dikonversi menjadi siswa', 201);
    }
}
