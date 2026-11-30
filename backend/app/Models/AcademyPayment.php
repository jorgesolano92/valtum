<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademyPayment extends Model
{
    use HasFactory;

    protected $table = 'academy_payments';

    protected $fillable = [
        'student_id',
        'course_id',
        'stripe_payment_intent_id',
        'amount',
        'currency',
        'status',
        'paid_at',
        'refunded_at',
        'stripe_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'stripe_response' => 'array',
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

    /**
     * Scope para pagos exitosos
     */
    public function scopeSucceeded($query)
    {
        return $query->where('status', 'succeeded');
    }

    /**
     * Scope para pagos reembolsados
     */
    public function scopeRefunded($query)
    {
        return $query->whereIn('status', ['refunded', 'partially_refunded']);
    }
}

