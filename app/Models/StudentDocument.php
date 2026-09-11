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
            self::TYPE_FAMILY_CARD => 'Kartu Keluarga (KK) - WNI',
            self::TYPE_BIRTH_CERTIFICATE => 'Akta Kelahiran - WNI',
            self::TYPE_PASSPORT => 'Passport - WNA',
            self::TYPE_FOREIGN_BIRTH_CERTIFICATE => 'Birth Certificate - WNA',
        ];
    }

    public static function documentTypeLabel(?string $type): ?string
    {
        return $type === null ? null : (self::documentTypeOptions()[$type] ?? $type);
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
