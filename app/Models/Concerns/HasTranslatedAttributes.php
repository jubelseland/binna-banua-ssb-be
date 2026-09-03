<?php

namespace App\Models\Concerns;

use App\Services\TranslationService;

trait HasTranslatedAttributes
{
    /** @return array{id: ?string, en: ?string} */
    public function translationPayload(string $attribute): array
    {
        $value = $this->getAttribute($attribute);

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : ['id' => $value, 'en' => $value];
        }

        return [
            'id' => is_array($value) && isset($value['id']) ? (string) $value['id'] : null,
            'en' => is_array($value) && isset($value['en']) ? (string) $value['en'] : null,
        ];
    }

    public function translated(string $attribute, string $locale = 'id'): ?string
    {
        return $this->translationPayload($attribute)[$locale] ?? null;
    }

    /** @param string|array{id?: string|null, en?: string|null}|null $value */
    protected function setTranslatedAttribute(string $attribute, string | array | null $value): void
    {
        if (is_array($value)) {
            $indonesian = $value['id'] ?? null;
            $english = $value['en'] ?? null;
        } else {
            $indonesian = $value;
            $english = filled($value)
                ? app(TranslationService::class)->translateToEnglish((string) $value)
                : null;
        }

        $this->attributes[$attribute] = json_encode([
            'id' => $indonesian,
            'en' => $english,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
