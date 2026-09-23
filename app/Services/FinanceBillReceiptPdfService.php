<?php

namespace App\Services;

use App\Models\FinanceBill;
use App\Models\FinancePayment;
use App\Models\Tenant;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class FinanceBillReceiptPdfService
{
    private const TEMPLATE_VERSION = 2;

    public function __construct(
        private readonly FinanceBillReceiptService $receiptService,
    ) {}

    public function download(FinanceBill $bill, User $user): Response
    {
        $disk = Storage::disk((string) config('filesystems.default'));
        $path = $this->cachePath($bill);

        if (! $disk->exists($path)) {
            $pdf = Pdf::loadView(
                'finance.bills.receipt',
                $this->receiptService->viewData($bill, $user, true),
            )
                ->setPaper([0, 0, 595.2756, 368.5039])
                ->setOption(['isRemoteEnabled' => false]);

            $disk->put($path, $pdf->output(), [
                'visibility' => 'private',
                'ContentType' => 'application/pdf',
            ]);
        }

        $contents = $disk->get($path);

        if (! is_string($contents)) {
            throw new RuntimeException('PDF kwitansi tidak dapat dibaca dari storage.');
        }

        $filename = 'kwitansi-' . $this->receiptService->receiptNumber($bill) . '.pdf';

        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($contents),
        ]);
    }

    private function cachePath(FinanceBill $bill): string
    {
        $tenant = Tenant::query()->whereKey($bill->tenant_id)->first();
        $payments = FinancePayment::query()
            ->where('finance_bill_id', $bill->id)
            ->orderBy('id')
            ->get(['id', 'amount_paid', 'paid_at', 'updated_at'])
            ->map(fn (FinancePayment $payment): array => [
                'id' => (string) $payment->id,
                'amount_paid' => (string) $payment->amount_paid,
                'paid_at' => (string) $payment->getRawOriginal('paid_at'),
                'updated_at' => (string) $payment->getRawOriginal('updated_at'),
            ])
            ->all();
        $version = hash('sha256', serialize([
            self::TEMPLATE_VERSION,
            (string) $bill->getRawOriginal('updated_at'),
            $tenant?->logo_path,
            $payments,
        ]));

        return 'finance/receipts/' . $bill->tenant_id . '/' . $bill->id . '/' . $version . '.pdf';
    }
}
