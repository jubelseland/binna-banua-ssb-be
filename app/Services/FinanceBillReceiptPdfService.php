<?php

namespace App\Services;

use App\Models\FinanceBill;
use App\Models\FinancePayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Browsershot\Browsershot;

final class FinanceBillReceiptPdfService
{
    private const TEMPLATE_VERSION = 4;

    public function __construct(
        private readonly FinanceBillReceiptService $receiptService,
    ) {}

    public function download(FinanceBill $bill, User $user, bool $inline = false): Response
    {
        $disk = Storage::disk((string) config('filesystems.default'));
        $path = $this->cachePath($bill);

        if (! $disk->exists($path)) {
            $html = view(
                'finance.bills.receipt-pdf',
                $this->receiptService->viewData($bill, $user),
            )->render();

            $browser = Browsershot::html($html)
                ->setNodeModulePath(base_path('node_modules'))
                ->windowSize(1280, 900)
                ->paperSize(210, 130, 'mm')
                ->margins(0, 0, 0, 0)
                ->showBackground()
                ->setOption('preferCSSPageSize', true)
                ->noSandbox()
                ->timeout(60);

            $chromePath = (string) config('services.receipt_pdf.puppeteer_executable_path', '');

            if (filled($chromePath)) {
                $browser->setChromePath($chromePath);
            }

            $disk->put($path, $browser->pdf(), [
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
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"',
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
