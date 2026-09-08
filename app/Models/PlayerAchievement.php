<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerAchievement extends Model
{
    use HasFactory;
    use HasUuids;

    public const TYPE_INDIVIDUAL = 'individual';

    public const TYPE_TEAM = 'team';

    protected $fillable = ['tenant_id', 'type', 'student_id', 'squad_id', 'achievement_type_id', 'title', 'level', 'organizer', 'location', 'achievement_date', 'rank', 'certificate_path', 'notes'];

    protected $casts = ['achievement_date' => 'date'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function achievementType(): BelongsTo
    {
        return $this->belongsTo(AchievementType::class);
    }

    public function squad(): BelongsTo
    {
        return $this->belongsTo(Squad::class);
    }
}
