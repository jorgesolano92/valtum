<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademyCourseView extends Model
{
    use HasFactory;

    protected $table = 'academy_course_views';

    protected $fillable = [
        'student_id',
        'course_id',
        'viewed_at',
        'progress_percentage',
        'last_position',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
        'progress_percentage' => 'integer',
        'last_position' => 'integer',
    ];

    /**
     * Estudiante
     */
    public function student()
    {
        return $this->belongsTo(AcademyStudent::class, 'student_id');
    }

    /**
     * Curso
     */
    public function course()
    {
        return $this->belongsTo(AcademyCourse::class, 'course_id');
    }
}

