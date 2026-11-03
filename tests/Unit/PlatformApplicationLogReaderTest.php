<?php

use App\Services\PlatformApplicationLogReader;
use Illuminate\Support\Str;

test('application log reader filters entries and redacts credentials', function (): void {
    $fileName = 'platform-log-test-' . Str::uuid() . '.log';
    $filePath = storage_path('logs' . DIRECTORY_SEPARATOR . $fileName);
    $logEntry = '[2026-10-29 10:00:00] local.ERROR: BTN API payment failed authorization=top-secret-value' . PHP_EOL
        . '#0 /app/Services/PaymentService.php(42): Gateway->charge()' . PHP_EOL;

    config(['logging.channels.daily.path' => $filePath]);
    file_put_contents($filePath, $logEntry);

    try {
        $result = app(PlatformApplicationLogReader::class)->read(
            $fileName,
            'ERROR',
            'Payment / BTN',
            'Gateway',
        );

        expect($result['entries'])->toHaveCount(1);

        $entry = $result['entries'][0];

        expect($entry)
            ->toMatchArray([
                'level' => 'ERROR',
                'source' => 'Payment / BTN',
                'timestamp' => '2026-10-29 10:00:00',
            ])
            ->and($entry['details'])
            ->toContain('[REDACTED]')
            ->not->toContain('top-secret-value');
    } finally {
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
});
