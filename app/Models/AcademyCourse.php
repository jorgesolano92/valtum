<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademyCourse extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'academy_courses';

    protected $fillable = [
        'title',
        'description',
        'thumbnail_path',
        'video_path',
        'video_url',
        'price',
        'is_free',
        'order',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_free' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Tags del curso
     */
    public function tags()
    {
        return $this->hasMany(AcademyCourseTag::class, 'course_id');
    }

    /**
     * Materiales de apoyo del curso
     */
    public function materials()
    {
        return $this->hasMany(AcademyCourseMaterial::class, 'course_id')->orderBy('id', 'asc');
    }

    /**
     * Estudiantes que tienen este curso
     */
    public function students()
    {
        return $this->belongsToMany(AcademyStudent::class, 'academy_student_courses', 'course_id', 'student_id')
            ->withPivot('payment_status', 'stripe_payment_intent_id', 'purchased_at')
            ->withTimestamps();
    }

    /**
     * Visualizaciones del curso
     */
    public function views()
    {
        return $this->hasMany(AcademyCourseView::class, 'course_id');
    }

    /**
     * Valoraciones del curso
     */
    public function ratings()
    {
        return $this->hasMany(AcademyCourseRating::class, 'course_id');
    }

    /**
     * Pagos del curso
     */
    public function payments()
    {
        return $this->hasMany(AcademyPayment::class, 'course_id');
    }

    /**
     * Propiedades que requieren este curso
     */
    public function requiredByAuctions()
    {
        return $this->hasMany(Auction::class, 'requires_academy_course_id');
    }

    /**
     * Scope para cursos activos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para cursos gratis
     */
    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    /**
     * Scope para cursos de pago
     */
    public function scopePaid($query)
    {
        return $query->where('is_free', false);
    }
}

