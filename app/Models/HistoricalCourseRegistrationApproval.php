<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricalCourseRegistrationApproval extends Model
{
    protected $fillable = [
        'registered_course_id', 'academic_detail_id', 'department_course_id',
        'approved_by', 'academic_session', 'reason', 'verified_course_snapshot', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['verified_course_snapshot' => 'array', 'approved_at' => 'datetime'];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function registeredCourse(): BelongsTo
    {
        return $this->belongsTo(RegisteredCourse::class);
    }

    protected function performUpdate(\Illuminate\Database\Eloquent\Builder $query): void
    {
        throw new \LogicException('Historical course registration approvals are immutable audit records.');
    }

    protected function performDeleteOnModel(): void
    {
        throw new \LogicException('Historical course registration approvals are immutable audit records.');
    }
}
