<?php

use App\Enums\OneTimeCodePurpose;
use App\Notifications\OneTimeCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Integration');
uses(TestCase::class)->in('Unit');

/**
 * Render view preview import generik dengan kolom sederhana untuk assertion.
 *
 * @param  array<string, mixed>  $preview
 * @param  array<int, string>  $keys
 */
function renderImportPreview(array $preview, array $keys, string $readyLabel = 'Siap diimpor'): string
{
    return view('filament.app.imports.preview', [
        'preview' => $preview,
        'previewError' => null,
        'columns' => array_map(fn (string $key): array => ['label' => $key, 'key' => $key], $keys),
        'unit' => 'data',
        'hint' => '',
        'readyLabel' => $readyLabel,
        'reportUrl' => null,
        'displayLimit' => 100,
    ])->render();
}

/** Returns the password reset code emailed to the address, failing the test when none was sent. */
function sentPasswordResetCode(string $email): string
{
    $code = null;

    Notification::assertSentOnDemand(
        OneTimeCodeNotification::class,
        function (OneTimeCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$code): bool {
            if ($notifiable->routes['mail'] !== $email || $notification->purpose !== OneTimeCodePurpose::PasswordReset) {
                return false;
            }

            $code = $notification->code;

            return true;
        },
    );

    return (string) $code;
}
