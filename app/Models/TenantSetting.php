<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSetting extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'tenant_settings';

    protected $fillable = [
        'tenant_id',
        'timezone',
        'student_leave_cooldown_days',
        'employee_leave_cooldown_days',
        'student_leave_min_notice_days',
        'employee_leave_min_notice_days',
    ];

    protected $casts = [
        'student_leave_cooldown_days' => 'integer',
        'employee_leave_cooldown_days' => 'integer',
        'student_leave_min_notice_days' => 'integer',
        'employee_leave_min_notice_days' => 'integer',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
