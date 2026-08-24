<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class StudentPhotoStorage
{
    public static function store(UploadedFile $file): string
    {
        $path = 'students/photos/' . (string) Str::uuid() . '.webp';
        $contents = ImageOptimizer::optimizeToWebp($file->getRealPath());

        $stored = Storage::disk('s3')->put($path, $contents, [
            'visibility' => 'public',
            'ContentType' => 'image/webp',
        ]);

        if (! $stored) {
            throw new RuntimeException('Foto siswa gagal disimpan.');
        }

        return $path;
    }

    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            return $path;
        }

        return Storage::disk('s3')->url($path);
    }

    public static function delete(?string $path): void
    {
        if (filled($path) && ! Str::startsWith($path, ['http://', 'https://', 'data:'])) {
            Storage::disk('s3')->delete($path);
        }
    }
}
