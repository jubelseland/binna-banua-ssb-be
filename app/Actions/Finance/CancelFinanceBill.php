<?php

namespace App\Actions\Finance;

use App\Exceptions\ApiException;
use App\Models\FinanceBill;
use App\Models\User;

final class CancelFinanceBill
{
    public function __invoke(User $user, FinanceBill $bill): FinanceBill
    {
        if ($user->tenant_id === null
            || (string) $bill->tenant_id !== (string) $user->tenant_id
            || (! $user->hasRole('admin') && ! $user->hasPermission('finance_bill.cancel'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin membatalkan tagihan', 403);
        }

        if (in_array($bill->status, ['paid', 'partially_paid'], true)) {
            throw new ApiException('BILL_NOT_CANCELLABLE', 'Tagihan yang sudah dibayar tidak dapat dibatalkan', 422);
        }

        $bill->update(['status' => 'cancelled']);

        return $bill->refresh();
    }
}
