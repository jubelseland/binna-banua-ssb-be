<?php

namespace App\Models;

use Database\Factories\RegistrationDocumentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationDocument extends Model
{
    /** @use HasFactory<RegistrationDocumentFactory> */
    use HasFactory;

    use HasUuids;

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'player_registration_id', 'document_type', 'path', 'original_name',
        'mime_type', 'size', 'verification_status', 'verification_notes', 'verified_by',
        'verified_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['size' => 'integer', 'verified_at' => 'datetime'];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<PlayerRegistration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(PlayerRegistration::class, 'player_registration_id');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
