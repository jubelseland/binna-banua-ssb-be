<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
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
