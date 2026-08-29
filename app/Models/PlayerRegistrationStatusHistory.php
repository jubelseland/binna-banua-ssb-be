<?php

namespace App\Models;

use Database\Factories\PlayerRegistrationStatusHistoryFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerRegistrationStatusHistory extends Model
{
    /** @use HasFactory<PlayerRegistrationStatusHistoryFactory> */
    use HasFactory;

    use HasUuids;

    /** @var list<string> */
    protected $fillable = ['tenant_id', 'player_registration_id', 'from_status', 'to_status', 'changed_by', 'note', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    /** @return BelongsTo<PlayerRegistration, $this> */
    public function registration(): BelongsTo
    {
        return $this->belongsTo(PlayerRegistration::class, 'player_registration_id');
    }

    /** @return BelongsTo<User, $this> */
    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
