<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ImportStudentsRequest;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentImportService;
use Illuminate\Http\JsonResponse;

class StudentImportController extends Controller
{
    use ApiResponse;

    public function __construct(private StudentImportService $imports) {}

    public function store(ImportStudentsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            $this->imports->import($user, $request->file('file')),
            'Import data siswa selesai',
        );
    }
}
