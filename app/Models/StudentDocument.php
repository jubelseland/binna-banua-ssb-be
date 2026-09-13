<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    public const TYPE_FAMILY_CARD = 'family_card';

    public const TYPE_BIRTH_CERTIFICATE = 'birth_certificate';

    public const TYPE_PASSPORT = 'passport';

    public const TYPE_FOREIGN_BIRTH_CERTIFICATE = 'foreign_birth_certificate';

    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'student_id', 'document_type', 'file_path', 'original_name', 'mime_type', 'file_size'];

    protected $casts = ['file_size' => 'integer'];

    /** @return array<string, string> */
    public static function documentTypeOptions(): array
    {
        return [
            self::TYPE_FAMILY_CARD => 'Kartu Keluarga',
            self::TYPE_BIRTH_CERTIFICATE => 'Akta Kelahiran',
            self::TYPE_PASSPORT => 'Passport',
            self::TYPE_FOREIGN_BIRTH_CERTIFICATE => 'Birth Certificate',
        ];
    }

    /**
     * @return array<string, array{id: string, en: string}>
     */
    public static function documentTypeLabels(): array
    {
        return [
            self::TYPE_FAMILY_CARD => ['id' => 'Kartu Keluarga', 'en' => 'Family Card'],
            self::TYPE_BIRTH_CERTIFICATE => ['id' => 'Akta Kelahiran', 'en' => 'Birth Certificate'],
            self::TYPE_PASSPORT => ['id' => 'Passport', 'en' => 'Passport'],
            self::TYPE_FOREIGN_BIRTH_CERTIFICATE => ['id' => 'Birth Certificate', 'en' => 'Birth Certificate'],
        ];
    }

    public static function documentTypeLabel(?string $type): ?string
    {
        return $type === null ? null : (self::documentTypeOptions()[$type] ?? $type);
    }

    /** @return array{id: string|null, en: string|null} */
    public static function documentTypeLabelPayload(?string $type): array
    {
        return self::documentTypeLabels()[$type] ?? ['id' => $type, 'en' => $type];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
