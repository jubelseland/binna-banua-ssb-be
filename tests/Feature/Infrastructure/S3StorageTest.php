<?php

use Illuminate\Support\Facades\Storage;

test('can upload and retrieve file from s3 compatible storage', function () {
    // We are testing the real S3 (Cloudflare R2) connection here.
    // In a real automated test suite, we usually fake this, but for infrastructure verification we use the real disk.

    $disk = Storage::disk('s3');
    $fileName = 'test-upload-' . uniqid() . '.txt';

    // 1. Upload file
    $uploaded = $disk->put($fileName, 'Hello from SIMS-SSB Backend Pest Test!');
    expect($uploaded)->toBeTrue();

    // 2. Check if exists
    $exists = $disk->exists($fileName);
    expect($exists)->toBeTrue();

    // 3. Delete file to clean up
    $deleted = $disk->delete($fileName);
    expect($deleted)->toBeTrue();

    // 4. Check if deleted
    $existsAfterDelete = $disk->exists($fileName);
    expect($existsAfterDelete)->toBeFalse();
})->group('infrastructure');
