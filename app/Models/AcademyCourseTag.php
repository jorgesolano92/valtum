<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademyCourseTag extends Model
{
    use HasFactory;

    protected $table = 'academy_course_tags';

    protected $fillable = [
        'course_id',
        'tag_name',
    ];

    /**
     * Curso al que pertenece el tag
     */
    public function course()
    {
        return $this->belongsTo(AcademyCourse::class, 'course_id');
    }
}

