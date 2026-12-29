<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CourseRegistrationLevelCorrection extends Model
{
    protected $fillable = [
        'student_course_id',
        'course_code',
        'academic_session',
        'from_level_id',
        'to_level_id',
        'registration_count',
        'result_count',
        'reason',
        'registration_changes',
        'result_changes',
        'corrected_by',
        'corrected_at',
    ];

    protected function casts(): array
    {
        return [
            'registration_changes' => 'array',
            'result_changes' => 'array',
            'corrected_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(StudentCourse::class, 'student_course_id');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function fromLevel(): BelongsTo
    {
        return $this->belongsTo(StudentLevel::class, 'from_level_id');
    }

    public function toLevel(): BelongsTo
    {
        return $this->belongsTo(StudentLevel::class, 'to_level_id');
    }

    protected function performUpdate(\Illuminate\Database\Eloquent\Builder $query): void
    {
        throw new LogicException('Course registration level corrections are immutable.');
    }

    protected function performDeleteOnModel(): void
    {
        throw new LogicException('Course registration level corrections are immutable.');
    }
}
