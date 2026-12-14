<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentCourseSuccessorMapping extends Model
{
    protected $fillable = [
        'source_department_course_id',
        'successor_department_course_id',
        'effective_session',
        'approved_by',
        'remarks',
        'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function sourceDepartmentCourse(): BelongsTo
    {
        return $this->belongsTo(DepartmentCourse::class, 'source_department_course_id');
    }

    public function successorDepartmentCourse(): BelongsTo
    {
        return $this->belongsTo(DepartmentCourse::class, 'successor_department_course_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
