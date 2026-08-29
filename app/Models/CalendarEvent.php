<?php

namespace App\Models;

use Database\Factories\CalendarEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 */
class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use HasFactory;

    use HasUuids;

    public const TYPE_HOLIDAY = 'holiday';

    public const TYPE_EVENT = 'event';

    /** @var array<string, mixed> */
    protected $attributes = [
        'type' => self::TYPE_EVENT,
        'affects_training' => false,
    ];

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'squad_id', 'type', 'title', 'starts_on', 'ends_on', 'affects_training', 'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'affects_training' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $user = auth()->user();

            if ($user instanceof User && $user->tenant_id !== null) {
                $query->where('calendar_events.tenant_id', $user->tenant_id);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Squad, $this> */
    public function squad(): BelongsTo
    {
        return $this->belongsTo(Squad::class);
    }

    public function coversDate(string $date): bool
    {
        return $date >= $this->starts_on->toDateString()
            && $date <= $this->ends_on->toDateString();
    }
}
