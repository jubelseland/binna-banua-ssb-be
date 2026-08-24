<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreStudentRequest;
use App\Http\Requests\Api\V1\StudentAttendanceIndexRequest;
use App\Http\Requests\Api\V1\StudentIndexRequest;
use App\Http\Requests\Api\V1\StudentSkillAssessmentIndexRequest;
use App\Http\Requests\Api\V1\StudentTournamentResultIndexRequest;
use App\Http\Requests\Api\V1\UpdateStudentRequest;
use App\Http\Resources\AttendanceResource;
use App\Http\Resources\SkillAssessmentResource;
use App\Http\Resources\StudentResource;
use App\Http\Resources\TournamentResultResource;
use App\Http\Traits\ApiResponse;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\SkillAssessmentService;
use App\Services\StudentService;
use App\Services\TournamentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private StudentService $studentService,
        private AttendanceService $attendanceService,
        private SkillAssessmentService $skillAssessmentService,
        private TournamentService $tournamentService,
    ) {}

    public function index(StudentIndexRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $students = $this->studentService->paginate($user, $request->validated());

        return $this->success(
            data: StudentResource::collection($students)->resolve(),
            message: 'Data siswa berhasil diambil',
            meta: [
                'current_page' => $students->currentPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
                'last_page' => $students->lastPage(),
            ],
            links: [
                'first' => $students->url(1),
                'last' => $students->url($students->lastPage()),
                'prev' => $students->previousPageUrl(),
                'next' => $students->nextPageUrl(),
            ],
        );
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->studentService->create($user, $request->validated());

        return $this->success(
            data: new StudentResource($student),
            message: 'Siswa berhasil ditambahkan',
            status: 201,
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->studentService->getById($user, $id);

        return $this->success(
            data: new StudentResource($student),
            message: 'Data siswa berhasil diambil',
        );
    }

    public function update(UpdateStudentRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $student = $this->studentService->update($user, $id, $request->validated());

        return $this->success(
            data: new StudentResource($student),
            message: 'Data siswa berhasil diperbarui',
        );
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->studentService->delete($user, $id);

        return response()->json(null, 204);
    }

    public function attendances(StudentAttendanceIndexRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $attendances = $this->attendanceService->paginateForStudent($user, $id, $request->validated());

        return $this->success(
            data: AttendanceResource::collection($attendances)->resolve(),
            message: 'Riwayat absensi berhasil diambil',
            meta: [
                'current_page' => $attendances->currentPage(),
                'per_page' => $attendances->perPage(),
                'total' => $attendances->total(),
                'last_page' => $attendances->lastPage(),
            ],
            links: [
                'first' => $attendances->url(1),
                'last' => $attendances->url($attendances->lastPage()),
                'prev' => $attendances->previousPageUrl(),
                'next' => $attendances->nextPageUrl(),
            ],
        );
    }

    public function skillAssessments(StudentSkillAssessmentIndexRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $assessments = $this->skillAssessmentService->paginateForStudent($user, $id, $request->validated());

        return $this->success(
            data: SkillAssessmentResource::collection($assessments)->resolve(),
            message: 'Riwayat perkembangan skill berhasil diambil',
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

    public function tournamentResults(StudentTournamentResultIndexRequest $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $results = $this->tournamentService->paginateStudentResults($user, $id, $request->validated());

        return $this->success(
            data: TournamentResultResource::collection($results)->resolve(),
            message: 'Riwayat hasil turnamen berhasil diambil',
            meta: [
                'current_page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'last_page' => $results->lastPage(),
            ],
            links: [
                'first' => $results->url(1),
                'last' => $results->url($results->lastPage()),
                'prev' => $results->previousPageUrl(),
                'next' => $results->nextPageUrl(),
            ],
        );
    }
}
