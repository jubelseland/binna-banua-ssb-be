<?php

namespace App\Actions\Finance;

use App\Exceptions\ApiException;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class RejectFinancePaymentAttempt
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function __invoke(User $user, string $attemptId, string $reason): FinancePaymentAttempt
    {
        $tenantId = $user->getAttribute('tenant_id');
        if (! is_string($tenantId) || (! $user->hasRole('admin') && ! $user->hasPermission('finance_payment.record'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin menolak pembayaran', 403);
        }

        $attempt = DB::transaction(function () use ($tenantId, $attemptId, $reason): FinancePaymentAttempt {
            $attemptReference = FinancePaymentAttempt::query()
                ->where('tenant_id', $tenantId)
                ->whereKey($attemptId)
                ->first();

            if (! $attemptReference instanceof FinancePaymentAttempt) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Payment attempt tidak ditemukan', 404);
            }

            $bill = FinanceBill::query()
                ->where('tenant_id', $tenantId)
                ->whereKey($attemptReference->finance_bill_id)
                ->lockForUpdate()
                ->first();

            if (! $bill instanceof FinanceBill) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Tagihan tidak ditemukan', 404);
            }

            $attempt = FinancePaymentAttempt::query()
                ->where('tenant_id', $tenantId)
                ->whereKey($attemptId)
                ->lockForUpdate()
                ->first();

            if (! $attempt instanceof FinancePaymentAttempt || (string) $attempt->finance_bill_id !== (string) $bill->getKey()) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Payment attempt tidak ditemukan', 404);
            }

            if ($attempt->provider === 'btn_snap') {
                throw new ApiException('BANK_VERIFICATION_REQUIRED', 'Status pembayaran BTN ditentukan oleh konfirmasi bank.', 409);
            }

            if ($attempt->status !== 'pending') {
                throw new ApiException('PAYMENT_ATTEMPT_NOT_PENDING', 'Pengajuan pembayaran ini sudah tidak menunggu verifikasi.', 409);
            }

            if ($bill->status === 'cancelled') {
                throw new ApiException('BILL_NOT_PAYABLE', 'Tagihan ini tidak dapat dibayar lagi', 422);
            }

            $attempt->forceFill([
                'status' => 'rejected',
                'rejection_reason' => $reason,
            ])->save();

            return $attempt;
        });

        $bill = $attempt->load('financeBill.student.user')->financeBill;
        $studentUser = $bill?->student?->user;

        if ($studentUser instanceof User) {
            $this->notifications->create(
                $studentUser,
                'finance_payment_attempt_rejected',
                ['id' => 'Pembayaran perlu diperbaiki', 'en' => 'Payment needs correction'],
                [
                    'id' => 'Pengajuan pembayaran untuk tagihan ' . $bill->title_id . ' ditolak. Alasan: ' . $reason,
                    'en' => 'The payment submission for bill ' . $bill->title_id . ' was rejected. Reason: ' . $reason,
                ],
                [
                    'finance_bill_id' => (string) $bill->getKey(),
                    'payment_attempt_id' => (string) $attempt->getKey(),
                    'status' => $attempt->status,
                    'rejection_reason' => $reason,
                ],
                $attempt,
            );
        }

        return $attempt;
    }
}
