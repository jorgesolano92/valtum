<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademyCourseRating extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'academy_course_ratings';

    protected $fillable = [
        'course_id',
        'student_id',
        'rating',
        'comment',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    /**
     * Curso valorado
     */
    public function course()
    {
        return $this->belongsTo(AcademyCourse::class, 'course_id');
    }

    /**
     * Estudiante que valoró
     */
    public function student()
    {
        return $this->belongsTo(AcademyStudent::class, 'student_id');
    }
}

