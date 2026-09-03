<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    use HasFactory;
    use HasUuids;

    public const TYPE_HOLIDAY = 'holiday';

    public const TYPE_EVENT = 'event';

    protected $fillable = ['tenant_id', 'title', 'type', 'start_date', 'end_date', 'affects_training', 'notes'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'affects_training' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
