<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EmployeeIndexRequest;
use App\Http\Requests\Api\V1\StoreEmployeeRequest;
use App\Http\Requests\Api\V1\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    use ApiResponse;

    public function __construct(private EmployeeService $employees) {}

    public function index(EmployeeIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employees = $this->employees->paginate($user, $request->validated());

        return $this->success(
            EmployeeResource::collection($employees)->resolve(),
            'Data personel berhasil diambil',
            meta: [
                'current_page' => $employees->currentPage(),
                'per_page' => $employees->perPage(),
                'total' => $employees->total(),
                'last_page' => $employees->lastPage(),
            ],
            links: [
                'first' => $employees->url(1),
                'last' => $employees->url($employees->lastPage()),
                'prev' => $employees->previousPageUrl(),
                'next' => $employees->nextPageUrl(),
            ],
        );
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new EmployeeResource($this->employees->create($user, $request->validated())),
            'Personel berhasil ditambahkan',
            201,
        );
    }

    public function show(Request $request, string $employee): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(new EmployeeResource($this->employees->find($user, $employee)), 'Data personel berhasil diambil');
    }

    public function update(UpdateEmployeeRequest $request, string $employee): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            new EmployeeResource($this->employees->update($user, $employee, $request->validated())),
            'Data personel berhasil diperbarui',
        );
    }

    public function destroy(Request $request, string $employee): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->employees->delete($user, $employee);

        return response()->json(null, 204);
    }
}
