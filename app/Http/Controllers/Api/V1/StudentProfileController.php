<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateStudentPasswordRequest;
use App\Http\Requests\Api\V1\UpdateStudentProfileRequest;
use App\Http\Resources\StudentResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\StudentDashboardService;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StudentProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private StudentService $students,
        private StudentDashboardService $dashboard,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->students->profile($user);
        Gate::forUser($user)->authorize('view', $student);

        return $this->success(new StudentResource($student), 'Profil siswa berhasil diambil');
    }

    public function update(UpdateStudentProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->students->profile($user);
        Gate::forUser($user)->authorize('update', $student);

        return $this->success(new StudentResource($this->students->updateProfile($user, $request->validated())), 'Profil siswa berhasil diperbarui');
    }

    public function updatePassword(UpdateStudentPasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->students->updatePassword($user, $request->string('password')->toString());

        return $this->success(null, 'Password siswa berhasil diperbarui');
    }

    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->students->profile($user);

        return $this->success([
            'student' => (new StudentResource($student))->resolve(),
            'summary' => $this->dashboard->summary($user),
        ], 'Dashboard siswa berhasil diambil');
    }
}
