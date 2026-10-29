<?php

use App\Models\PlatformUser;
use App\Services\PlatformApplicationLogReader;
use Illuminate\Support\Str;

test('active platform users can view application logs', function (): void {
    $platformUser = PlatformUser::factory()->create();

    $this->actingAs($platformUser, 'platform')
        ->get('/platform/application-logs')
        ->assertOk()
        ->assertSee('Pantau aktivitas backend SSB')
        ->assertSee('Log Laravel dari dashboard, PWA, API, queue, scheduler, dan integrasi backend.');
});

test('inactive platform users cannot view application logs', function (): void {
    $platformUser = PlatformUser::factory()->create(['is_active' => false]);

    $this->actingAs($platformUser, 'platform')
        ->get('/platform/application-logs')
        ->assertForbidden();
});

test('application log copy has a fallback for non-secure local pages', function (): void {
    $platformUser = PlatformUser::factory()->create();

    $this->actingAs($platformUser, 'platform')
        ->get('/platform/application-logs')
        ->assertOk()
        ->assertSee("document.execCommand('copy')", false);
});

test('application logs provide previous and next page navigation', function (): void {
    $platformUser = PlatformUser::factory()->create();
    $fileName = 'platform-log-pagination-' . Str::uuid() . '.log';
    $filePath = storage_path('logs' . DIRECTORY_SEPARATOR . $fileName);
    $entries = collect(range(1, 51))
        ->map(fn (int $index): string => sprintf(
            '[2026-10-29 10:%02d:00] local.INFO: Application activity %d',
            $index,
            $index,
        ))
        ->implode(PHP_EOL);

    config(['logging.channels.daily.path' => $filePath]);

    try {
        file_put_contents($filePath, $entries . PHP_EOL);

        $firstPage = app(PlatformApplicationLogReader::class)->read($fileName, '', '', '');

        expect($firstPage['has_more'])->toBeTrue();

        $this->actingAs($platformUser, 'platform')
            ->get('/platform/application-logs?' . http_build_query(['file' => $fileName]))
            ->assertOk()
            ->assertSee('Halaman 1')
            ->assertSee('Selanjutnya');

        $query = http_build_query([
            'file' => $fileName,
            'cursor' => $firstPage['next_cursor'],
            'cursor_history' => ['first'],
        ]);

        $secondPageResponse = $this->get('/platform/application-logs?' . $query)
            ->assertOk()
            ->assertSee('Halaman 2')
            ->assertSee('Sebelumnya');

        preg_match('/<a rel="prev" href="([^"]+)"/', $secondPageResponse->getContent(), $previousLink);
        expect($previousLink)->toHaveCount(2);

        $previousUrl = html_entity_decode($previousLink[1], ENT_QUOTES);
        $previousPath = parse_url($previousUrl, PHP_URL_PATH);
        $previousQuery = parse_url($previousUrl, PHP_URL_QUERY);

        $this->get($previousPath . '?' . $previousQuery)
            ->assertOk()
            ->assertSee('Halaman 1')
            ->assertSee('Selanjutnya');
    } finally {
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }
});
