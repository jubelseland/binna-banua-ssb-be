<?php

namespace App\Actions\Finance;

use App\Exceptions\ApiException;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class CancelFinanceBill
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function __invoke(User $user, FinanceBill $bill): FinanceBill
    {
        if ($user->tenant_id === null
            || (string) $bill->tenant_id !== (string) $user->tenant_id
            || (! $user->hasRole('admin') && ! $user->hasPermission('finance_bill.cancel'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin membatalkan tagihan', 403);
        }

        $bill = DB::transaction(function () use ($bill, $user): FinanceBill {
            $lockedBill = FinanceBill::query()
                ->where('tenant_id', $user->tenant_id)
                ->whereKey($bill->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedBill->status, ['paid', 'scholarship_covered', 'partially_paid'], true)) {
                throw new ApiException('BILL_NOT_CANCELLABLE', 'Tagihan yang sudah dibayar tidak dapat dibatalkan', 422);
            }

            $lockedBill->update(['status' => 'cancelled']);

            FinancePaymentAttempt::query()
                ->where('tenant_id', $user->tenant_id)
                ->where('finance_bill_id', $lockedBill->getKey())
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            return $lockedBill;
        });

        $student = $bill->load('student.user')->student;
        if ($student?->user instanceof User) {
            $this->notifications->create(
                $student->user,
                'finance_bill_cancelled',
                ['id' => 'Tagihan dibatalkan', 'en' => 'Bill cancelled'],
                ['id' => 'Tagihan ' . $bill->title_id . ' telah dibatalkan.', 'en' => 'Bill ' . $bill->title_id . ' has been cancelled.'],
                ['finance_bill_id' => (string) $bill->id, 'status' => $bill->status],
                $bill,
            );
        }

        return $bill->refresh();
    }
}
