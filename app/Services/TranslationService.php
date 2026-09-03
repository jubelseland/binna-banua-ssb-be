<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

final class TranslationService
{
    public function translateToEnglish(string $indonesian): string
    {
        if (blank($indonesian)) {
            return $indonesian;
        }

        $apiKey = config('services.google_translate.key');

        if (blank($apiKey)) {
            return $indonesian;
        }

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withQueryParameters(['key' => $apiKey])
                ->post('https://translation.googleapis.com/language/translate/v2', [
                    'q' => $indonesian,
                    'source' => 'id',
                    'target' => 'en',
                    'format' => 'text',
                ]);

            $translation = $response->json('data.translations.0.translatedText');

            return $response->successful() && is_string($translation) && filled($translation)
                ? html_entity_decode($translation, ENT_QUOTES | ENT_HTML5, 'UTF-8')
                : $indonesian;
        } catch (Throwable) {
            return $indonesian;
        }
    }
}
