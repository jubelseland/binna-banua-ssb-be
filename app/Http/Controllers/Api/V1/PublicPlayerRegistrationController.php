<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PublicRegistrationStatusRequest;
use App\Http\Requests\Api\V1\StorePlayerRegistrationRequest;
use App\Http\Requests\Api\V1\UploadRegistrationDocumentRequest;
use App\Http\Resources\PlayerRegistrationResource;
use App\Http\Resources\RegistrationDocumentResource;
use App\Http\Traits\ApiResponse;
use App\Services\PlayerRegistrationService;
use Illuminate\Http\JsonResponse;

class PublicPlayerRegistrationController extends Controller
{
    use ApiResponse;

    public function __construct(private PlayerRegistrationService $registrations) {}

    public function store(StorePlayerRegistrationRequest $request): JsonResponse
    {
        $result = $this->registrations->submit($request->validated());
        $data = (new PlayerRegistrationResource($result['registration']))->resolve($request);
        $data['status_token'] = $result['status_token'];

        return $this->success($data, 'Pendaftaran pemain berhasil dikirim', 201);
    }

    public function status(PublicRegistrationStatusRequest $request, string $registration): JsonResponse
    {
        return $this->success(
            new PlayerRegistrationResource($this->registrations->findPublic($registration, $request->validated('status_token'))),
            'Status pendaftaran berhasil diambil',
        );
    }

    public function upload(UploadRegistrationDocumentRequest $request, string $registration): JsonResponse
    {
        $document = $this->registrations->upload(
            $registration,
            $request->validated('status_token'),
            $request->file('document'),
            $request->validated('document_type'),
        );

        return $this->success(new RegistrationDocumentResource($document), 'Dokumen pendaftaran berhasil diunggah', 201);
    }
}
