<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgeClass extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'code', 'name', 'age', 'is_active'];

    protected $casts = ['age' => 'integer', 'is_active' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function squads(): HasMany
    {
        return $this->hasMany(Squad::class);
    }
}
