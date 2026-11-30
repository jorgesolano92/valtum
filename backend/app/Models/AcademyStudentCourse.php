<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademyStudentCourse extends Model
{
    use HasFactory;

    protected $table = 'academy_student_courses';

    protected $fillable = [
        'student_id',
        'course_id',
        'payment_status',
        'stripe_payment_intent_id',
        'purchased_at',
    ];

    protected $casts = [
        'purchased_at' => 'datetime',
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

