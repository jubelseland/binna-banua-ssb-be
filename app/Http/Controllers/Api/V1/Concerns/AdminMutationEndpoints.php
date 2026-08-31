<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Actions\Announcement\CreateAnnouncement;
use App\Actions\Announcement\PublishAnnouncement;
use App\Actions\Finance\CreateFinanceBill;
use App\Actions\Finance\SettleFinancePayment;
use App\Actions\Leave\ReviewEmployeeLeave;
use App\Actions\Marketplace\CompleteMarketplaceOrder;
use App\Actions\Student\ReviewStudentRegistration;
use App\Actions\Training\SaveTrainingPeriod;
use App\Http\Requests\Api\V1\CompleteMarketplaceOrderRequest;
use App\Models\AchievementType;
use App\Models\Announcement;
use App\Models\EmployeeLeaveRequest;
use App\Models\HealthPartner;
use App\Models\PlayerAchievement;
use App\Models\Student;
use App\Models\StudentLeaveRequest;
use App\Models\TrainingPeriod;
use App\Services\InjuryService;
use App\Services\PlayerReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait AdminMutationEndpoints
{
    public function adminAcceptStudent(Request $request, string $student): JsonResponse
    {
        return $this->reviewStudent($request, $student, 'accept');
    }

    public function adminRejectStudent(Request $request, string $student): JsonResponse
    {
        return $this->reviewStudent($request, $student, 'reject');
    }

    public function adminReviewEmployeeLeave(Request $request, string $leave, string $action): JsonResponse
    {
        $user = $this->admin($request, $action === 'approve' ? 'employee_leave.approve' : 'employee_leave.reject');
        $record = EmployeeLeaveRequest::query()->where('tenant_id', $user->tenant_id)->whereKey($leave)->first();

        if ($record === null) {
            throw $this->notFound('Izin Employee tidak ditemukan');
        }

        $record = app(ReviewEmployeeLeave::class)($record, $user, $action === 'approve');

        return $this->success($record->toArray());
    }

    public function adminReviewStudentLeave(Request $request, string $leave, string $action): JsonResponse
    {
        $user = $this->admin($request, $action === 'approve' ? 'student_leave.admin_approve' : 'student_leave.admin_reject');
        $record = StudentLeaveRequest::query()
            ->where('tenant_id', $user->tenant_id)
            ->whereKey($leave)
            ->first();

        if ($record === null) {
            throw $this->notFound('Izin siswa tidak ditemukan');
        }

        $record = app(ReviewStudentLeaveByAdmin::class)($record, $user, $action === 'approve');

        return $this->success($record->refresh()->toArray());
    }

    public function adminCompleteMarketplaceOrder(CompleteMarketplaceOrderRequest $request, string $order): JsonResponse
    {
        $user = $this->admin($request, 'marketplace.order.complete');
        $data = $request->validated();
        $record = app(CompleteMarketplaceOrder::class)($user, $order, $data);

        return $this->success($record->toArray());
    }

    public function adminCreateReport(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'report.create');
        $data = $request->validate(['student_id' => ['required', 'uuid'], 'training_period_id' => ['required', 'uuid'], 'average_score' => ['required', 'numeric', 'between:0,100'], 'file' => ['required', 'file', 'max:20480']]);
        $report = app(PlayerReportService::class)->create($user, $data);

        return $this->success($report->toArray(), 'Raport berhasil dibuat', 201);
    }

    public function adminStoreAchievement(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'achievement.create');
        $data = $request->validate(['student_id' => ['required', 'uuid'], 'achievement_type_id' => ['required', 'uuid'], 'title' => ['required', 'string', 'max:200'], 'level' => ['nullable', 'string', 'max:80'], 'organizer' => ['nullable', 'string', 'max:150'], 'achievement_date' => ['required', 'date'], 'rank' => ['nullable', 'string', 'max:50'], 'certificate' => ['nullable', 'file', 'max:10240'], 'notes' => ['nullable', 'string']]);
        $this->sameTenant(Student::class, $user, $data['student_id']);
        $this->sameTenant(AchievementType::class, $user, $data['achievement_type_id']);
        $attributes = ['tenant_id' => $user->tenant_id, 'student_id' => $data['student_id'], 'achievement_type_id' => $data['achievement_type_id'] ?? null, 'title' => $data['title'], 'level' => $data['level'] ?? null, 'organizer' => $data['organizer'] ?? null, 'achievement_date' => $data['achievement_date'], 'rank' => $data['rank'] ?? null, 'notes' => $data['notes'] ?? null];
        if (isset($data['certificate'])) {
            $attributes['certificate_path'] = $data['certificate']->store('students/achievements', 'local');
        }

        return $this->success(PlayerAchievement::query()->create($attributes)->toArray(), 'Prestasi berhasil dibuat', 201);
    }

    public function adminStoreInjury(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'injury.create');
        $data = $request->validate(['student_id' => ['required', 'uuid'], 'training_session_id' => ['nullable', 'uuid'], 'occurred_at' => ['required', 'date'], 'location' => ['nullable', 'string', 'max:150'], 'injury_type' => ['required', 'string', 'max:100'], 'severity' => ['required', 'string', 'max:30'], 'initial_treatment' => ['nullable', 'string'], 'notes' => ['nullable', 'string']]);

        return $this->success(app(InjuryService::class)->create($user, $data)->toArray(), 'Cedera berhasil dicatat', 201);
    }

    public function adminStoreHealthPartner(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'health_partner.manage');
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'facility_type' => ['required', 'string', 'max:50'], 'phone' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string'], 'operating_hours' => ['nullable', 'string'], 'is_active' => ['sometimes', 'boolean'], 'notes' => ['nullable', 'string']]);

        return $this->success(HealthPartner::query()->create(['tenant_id' => $user->tenant_id] + $data)->toArray(), 'Mitra kesehatan berhasil dibuat', 201);
    }

    public function adminStoreFinanceBill(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'finance_bill.create');
        $data = $request->validate(['student_id' => ['required', 'uuid'], 'bill_type_id' => ['required', 'uuid'], 'period_key' => ['nullable', 'string', 'max:30'], 'title' => ['required', 'string', 'max:200'], 'due_date' => ['nullable', 'date'], 'notes' => ['nullable', 'string']]);
        $bill = app(CreateFinanceBill::class)($user, $data);

        return $this->success($bill->toArray(), 'Tagihan berhasil dibuat', 201);
    }

    public function adminSettleFinancePayment(Request $request, string $attempt): JsonResponse
    {
        $user = $this->admin($request, 'finance_payment.record');
        $payment = app(SettleFinancePayment::class)($user, $attempt);

        return $this->success($payment->toArray(), 'Pembayaran berhasil dicatat', 201);
    }

    public function adminStoreAnnouncement(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'announcement.create');
        $data = $request->validate(['title_indonesian' => ['required', 'string', 'max:200'], 'content_indonesian' => ['required', 'string'], 'title_english' => ['required', 'string', 'max:200'], 'content_english' => ['required', 'string'], 'expires_at' => ['nullable', 'date'], 'targets' => ['sometimes', 'array'], 'targets.*.target_type' => ['required_with:targets', 'in:all,role,age_class,squad,student,employee'], 'targets.*.target_id' => ['nullable', 'uuid']]);
        $announcement = app(CreateAnnouncement::class)($user, $data);

        return $this->success($announcement->toArray(), 'Announcement berhasil dibuat', 201);
    }

    public function adminPublishAnnouncement(Request $request, string $announcement): JsonResponse
    {
        $user = $this->admin($request, 'announcement.publish');
        $record = Announcement::query()->where('tenant_id', $user->tenant_id)->whereKey($announcement)->with('targets')->first();
        if ($record === null) {
            throw $this->notFound('Announcement tidak ditemukan');
        }
        $record = app(PublishAnnouncement::class)($record, $user);

        return $this->success($record->toArray(), 'Announcement dipublikasikan');
    }

    public function adminStoreTrainingPeriod(Request $request): JsonResponse
    {
        $user = $this->admin($request, 'training_period.create');
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'reference_year' => ['required', 'integer'], 'is_active' => ['sometimes', 'boolean']]);
        $period = app(SaveTrainingPeriod::class)($user, $data);

        return $this->success($period->toArray(), 'Periode latihan berhasil dibuat', 201);
    }

    public function adminUpdateTrainingPeriod(Request $request, string $period): JsonResponse
    {
        $user = $this->admin($request, 'training_period.update');
        $record = TrainingPeriod::query()->where('tenant_id', $user->tenant_id)->whereKey($period)->first();
        if ($record === null) {
            throw $this->notFound('Periode latihan tidak ditemukan');
        }
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:100'], 'start_date' => ['sometimes', 'date'], 'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'], 'reference_year' => ['sometimes', 'integer'], 'is_active' => ['sometimes', 'boolean']]);
        $record = app(SaveTrainingPeriod::class)($user, $data, $record);

        return $this->success($record->toArray());
    }

    private function reviewStudent(Request $request, string $studentId, string $action): JsonResponse
    {
        $user = $this->admin($request, 'student.registration.' . ($action === 'accept' ? 'accept' : 'reject'));
        $student = Student::query()->where('tenant_id', $user->tenant_id)->whereKey($studentId)->first();

        if ($student === null) {
            throw $this->notFound('Student tidak ditemukan');
        }

        $student = app(ReviewStudentRegistration::class)($student, $user, $action);

        return $this->success($student->refresh()->toArray());
    }
}
