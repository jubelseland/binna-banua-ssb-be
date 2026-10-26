<?php

namespace App\Actions\Finance;

use App\Models\FinanceBill;
use App\Models\Scholarship;
use App\Models\StudentScholarship;
use Illuminate\Database\Eloquent\Builder;

final class ApplyScholarshipDiscountToBill
{
    public function applyToBill(FinanceBill $bill): FinanceBill
    {
        $effectiveDate = $bill->due_date?->toDateString() ?? $bill->issued_at?->toDateString() ?? today()->toDateString();
        $assignment = StudentScholarship::query()
            ->where('tenant_id', $bill->tenant_id)
            ->where('student_id', $bill->student_id)
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', $effectiveDate)
            ->where(fn (Builder $query): Builder => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $effectiveDate))
            ->whereHas('scholarship', fn (Builder $query): Builder => $query
                ->where('tenant_id', $bill->tenant_id)
                ->where('is_active', true)
                ->whereHas('billTypes', fn (Builder $billTypeQuery): Builder => $billTypeQuery
                    ->where('bill_types.tenant_id', $bill->tenant_id)
                    ->whereKey($bill->bill_type_id)))
            ->with('scholarship')
            ->orderByDesc('starts_on')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        $scholarship = $assignment?->scholarship;

        if ($scholarship instanceof Scholarship) {
            $this->applyScholarship($bill, $scholarship);
        }

        return $bill;
    }

    public function recalculateUnpaidBills(StudentScholarship $assignment): int
    {
        $assignment->loadMissing('scholarship.billTypes');
        $scholarship = $assignment->scholarship;

        if (! $assignment->is_active || ! $scholarship instanceof Scholarship || ! $scholarship->is_active) {
            return 0;
        }

        $billTypeIds = $scholarship->billTypes
            ->where('tenant_id', $assignment->tenant_id)
            ->modelKeys();

        if ($billTypeIds === []) {
            return 0;
        }

        $bills = FinanceBill::query()
            ->where('tenant_id', $assignment->tenant_id)
            ->where('student_id', $assignment->student_id)
            ->whereIn('bill_type_id', $billTypeIds)
            ->whereIn('status', ['issued', 'overdue'])
            ->whereDoesntHave('payments')
            ->whereDoesntHave('paymentAttempts', fn (Builder $query): Builder => $query->where('status', 'pending'))
            ->where(function (Builder $query) use ($assignment): void {
                $query
                    ->where(function (Builder $dueDateQuery) use ($assignment): void {
                        $dueDateQuery->whereNotNull('due_date');

                        if ($assignment->starts_on !== null) {
                            $dueDateQuery->whereDate('due_date', '>=', $assignment->starts_on->toDateString());
                        }

                        if ($assignment->ends_on !== null) {
                            $dueDateQuery->whereDate('due_date', '<=', $assignment->ends_on->toDateString());
                        }
                    })
                    ->orWhere(function (Builder $issuedDateQuery) use ($assignment): void {
                        $issuedDateQuery->whereNull('due_date');

                        if ($assignment->starts_on !== null) {
                            $issuedDateQuery->whereDate('issued_at', '>=', $assignment->starts_on->toDateString());
                        }

                        if ($assignment->ends_on !== null) {
                            $issuedDateQuery->whereDate('issued_at', '<=', $assignment->ends_on->toDateString());
                        }
                    });
            })
            ->get();

        $bills->each(fn (FinanceBill $bill): FinanceBill => $this->applyToBill($bill));

        return $bills->count();
    }

    private function applyScholarship(FinanceBill $bill, Scholarship $scholarship): FinanceBill
    {
        $originalAmount = (float) $bill->original_amount;
        $discountAmount = match ($scholarship->discount_type) {
            'full' => $originalAmount,
            'percentage' => $originalAmount * ((float) $scholarship->discount_value / 100),
            'fixed' => (float) $scholarship->discount_value,
            default => 0.0,
        };
        $discountAmount = round(min(max($discountAmount, 0), $originalAmount), 2);
        $amountDue = round(max($originalAmount - $discountAmount, 0), 2);
        $billStatus = $amountDue === 0.0
            ? 'scholarship_covered'
            : ($bill->due_date !== null && $bill->due_date->isBefore(today()) ? 'overdue' : 'issued');

        $bill->forceFill([
            'discount_amount' => $discountAmount,
            'amount_due' => $amountDue,
            'status' => $billStatus,
        ])->save();

        return $bill;
    }
}
