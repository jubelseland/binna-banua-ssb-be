<?php

namespace App\Actions\Finance;

use App\Exceptions\ApiException;
use App\Models\BillingRule;
use App\Models\BillType;
use App\Models\FinanceBill;
use App\Models\Student;
use App\Models\StudentFeeOverride;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class CreateFinanceBill
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /** @param array<string, mixed> $data */
    public function __invoke(User $user, array $data): FinanceBill
    {
        if ($user->tenant_id === null || (! $user->hasRole('admin') && ! $user->hasPermission('finance_bill.create'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin membuat tagihan', 403);
        }

        $bill = DB::transaction(function () use ($user, $data): FinanceBill {
            $student = Student::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($data['student_id'])
                ->first();
            $billType = BillType::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($data['bill_type_id'])
                ->first();

            if ($student === null || $billType === null) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Student atau jenis tagihan tidak ditemukan', 404);
            }

            $amount = (float) $billType->default_amount;
            $membership = $student->squadMemberships()->where('status', 'active')->with('squad')->first();
            $override = StudentFeeOverride::query()
                ->where('tenant_id', $user->tenant_id)
                ->where('student_id', $student->id)
                ->where('bill_type_id', $billType->id)
                ->where('is_active', true)
                ->first();

            if ($override !== null) {
                $amount = (float) $override->amount;
            } else {
                $rule = $membership === null ? null : BillingRule::query()
                    ->where('tenant_id', $user->tenant_id)
                    ->where('bill_type_id', $billType->id)
                    ->where('is_active', true)
                    ->where(function ($query) use ($membership): void {
                        $query->where('squad_id', $membership->squad_id)
                            ->orWhere('age_class_id', $membership->squad?->age_class_id);
                    })
                    ->orderByRaw('CASE WHEN squad_id IS NOT NULL THEN 1 ELSE 2 END')
                    ->first();

                if ($rule !== null) {
                    $amount = (float) $rule->amount;
                }
            }

            $discount = 0.0;
            $scholarship = $student->scholarships()->where('is_active', true)->with('scholarship')->first();

            if ($scholarship?->scholarship !== null) {
                $discount = match ($scholarship->scholarship->discount_type) {
                    'full' => $amount,
                    'percentage' => $amount * ((float) $scholarship->scholarship->discount_value / 100),
                    'fixed' => (float) $scholarship->scholarship->discount_value,
                    default => 0.0,
                };
            }

            return FinanceBill::query()->create([
                'tenant_id' => $user->tenant_id,
                'student_id' => $student->id,
                'bill_type_id' => $billType->id,
                'title' => $data['title'],
                'original_amount' => $amount,
                'discount_amount' => min($discount, $amount),
                'amount_due' => max($amount - $discount, 0),
                'issued_at' => now(),
                'due_date' => $data['due_date'] ?? null,
                'status' => 'issued',
                'notes' => $data['notes'] ?? null,
            ]);
        });

        $student = $bill->load('student.user')->student;
        if ($student?->user instanceof User) {
            $this->notifications->create(
                $student->user,
                'finance_bill_issued',
                ['id' => 'Tagihan baru', 'en' => 'New bill'],
                ['id' => 'Tagihan baru telah diterbitkan: ' . $bill->title . '.', 'en' => 'A new bill has been issued: ' . $bill->title . '.'],
                ['finance_bill_id' => (string) $bill->id, 'status' => $bill->status, 'amount_due' => (string) $bill->amount_due],
                $bill,
            );
        }

        return $bill;
    }
}
