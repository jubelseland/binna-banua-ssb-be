<?php

namespace App\Actions\Finance;

use App\Exceptions\ApiException;
use App\Models\FinanceBill;
use App\Models\FinancePaymentAttempt;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class CreateFinancePaymentAttempt
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    /** @param array{amount: int|float|string, channel: string, idempotency_key: string} $data */
    public function __invoke(User $user, FinanceBill $bill, array $data): FinancePaymentAttempt
    {
        try {
            $attempt = DB::transaction(function () use ($user, $bill, $data): FinancePaymentAttempt {
                $existing = FinancePaymentAttempt::query()
                    ->where('tenant_id', $user->tenant_id)
                    ->where('idempotency_key', $data['idempotency_key'])
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if ((string) $existing->finance_bill_id !== (string) $bill->id || (float) $existing->amount !== (float) $data['amount']) {
                        throw new ApiException('IDEMPOTENCY_CONFLICT', 'Idempotency key sudah digunakan untuk pembayaran lain', 409);
                    }

                    return $existing;
                }

                return FinancePaymentAttempt::query()->create([
                    'tenant_id' => $user->tenant_id,
                    'finance_bill_id' => $bill->id,
                    'provider' => 'offline',
                    'channel' => $data['channel'],
                    'amount' => $data['amount'],
                    'idempotency_key' => $data['idempotency_key'],
                    'status' => 'pending',
                ]);
            });

            if ($attempt->wasRecentlyCreated) {
                $this->notifications->createForUsers(
                    $this->notifications->admins((string) $user->tenant_id),
                    'finance_payment_attempt_created',
                    ['id' => 'Pembayaran baru menunggu verifikasi', 'en' => 'New payment awaiting verification'],
                    ['id' => 'Ada pembayaran baru yang menunggu verifikasi.', 'en' => 'A new payment is awaiting verification.'],
                    ['finance_bill_id' => (string) $bill->id, 'payment_attempt_id' => (string) $attempt->id, 'status' => $attempt->status],
                    $attempt,
                );
            }

            return $attempt;
        } catch (UniqueConstraintViolationException) {
            $existing = FinancePaymentAttempt::query()
                ->where('tenant_id', $user->tenant_id)
                ->where('idempotency_key', $data['idempotency_key'])
                ->firstOrFail();

            if ((string) $existing->finance_bill_id !== (string) $bill->id || (float) $existing->amount !== (float) $data['amount']) {
                throw new ApiException('IDEMPOTENCY_CONFLICT', 'Idempotency key sudah digunakan untuk pembayaran lain', 409);
            }

            return $existing;
        }
    }
}
