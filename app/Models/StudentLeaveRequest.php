<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentLeaveRequest extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'student_id', 'start_date', 'end_date', 'reason', 'attachment_path', 'idempotency_key', 'idempotency_hash', 'status', 'coach_reviewed_by', 'coach_reviewed_at', 'coach_review_notes', 'admin_reviewed_by', 'admin_reviewed_at', 'admin_review_notes', 'auto_approve_at', 'approval_source'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'coach_reviewed_at' => 'datetime', 'admin_reviewed_at' => 'datetime', 'auto_approve_at' => 'datetime'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function coachReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_reviewed_by');
    }

    public function adminReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_reviewed_by');
    }
}
