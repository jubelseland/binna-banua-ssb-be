<?php

namespace App\Models;

use Database\Factories\ParentStudentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentStudent extends Model
{
    /** @use HasFactory<ParentStudentFactory> */
    use HasFactory;

    use HasUuids;

    protected $table = 'parent_student';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'student_id',
        'relation',
        'is_primary_contact',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_primary_contact' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary_contact' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
