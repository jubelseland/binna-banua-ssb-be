<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSetting extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'latitude', 'longitude', 'radius_meters', 'require_selfie', 'is_active'];

    protected $casts = ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'radius_meters' => 'integer', 'require_selfie' => 'boolean', 'is_active' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
