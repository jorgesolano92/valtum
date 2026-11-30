<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Contracts\JWTSubject;

class AcademyStudent extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'academy_students';

    protected $fillable = [
        'user_id',
        'email',
        'firstname',
        'lastname',
        'password',
        'academy_registered_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'deleted_at',
    ];

    protected $casts = [
        'academy_registered_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    /**
     * Mutator para hashear la contraseña automáticamente
     */
    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = Hash::make($value);
    }

    /**
     * Relación con el usuario normal (opcional)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cursos del estudiante
     */
    public function courses()
    {
        return $this->belongsToMany(AcademyCourse::class, 'academy_student_courses', 'student_id', 'course_id')
            ->withPivot('payment_status', 'stripe_payment_intent_id', 'purchased_at')
            ->withTimestamps();
    }

    /**
     * Visualizaciones del estudiante
     */
    public function views()
    {
        return $this->hasMany(AcademyCourseView::class, 'student_id');
    }

    /**
     * Pagos del estudiante
     */
    public function payments()
    {
        return $this->hasMany(AcademyPayment::class, 'student_id');
    }

    /**
     * Verificar si el estudiante tiene acceso a un curso
     */
    public function hasAccessToCourse($courseId)
    {
        $course = AcademyCourse::find($courseId);
        
        if (!$course) {
            return false;
        }

        // Si es gratis, tiene acceso
        if ($course->is_free) {
            return true;
        }

        // Verificar si tiene el curso comprado
        return $this->courses()
            ->where('academy_courses.id', $courseId)
            ->where('academy_student_courses.payment_status', 'paid')
            ->exists();
    }
}

