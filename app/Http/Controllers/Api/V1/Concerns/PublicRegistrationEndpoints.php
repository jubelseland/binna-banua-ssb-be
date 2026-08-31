<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Actions\Student\RegisterStudent;
use App\Exceptions\ApiException;
use App\Http\Requests\Api\V1\RegisterStudentRequest;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait PublicRegistrationEndpoints
{
    public function register(RegisterStudentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $tenant = $this->publicTenant($request);

        $student = app(RegisterStudent::class)($tenant, $data);

        return $this->success($student->toArray(), 'Pendaftaran siswa berhasil dikirim', 201);
    }

    private function publicTenant(Request $request): Tenant
    {
        $slug = $request->header('X-Tenant-Slug');
        $query = Tenant::query()->where('status', 'active');
        $tenant = $slug === null ? $query->orderBy('created_at')->first() : $query->where('slug', $slug)->first();
        if ($tenant === null) {
            throw new ApiException('TENANT_ACCESS_DENIED', 'Tenant pendaftaran tidak ditemukan', 422);
        }

        return $tenant;
    }
}
