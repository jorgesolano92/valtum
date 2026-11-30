<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademyCourseMaterial extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'academy_course_materials';

    protected $fillable = [
        'course_id',
        'file_name',
        'file_path',
        'file_type',
        'file_extension',
        'file_size',
        'display_name',
        'description',
        'order',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'order' => 'integer',
    ];

    /**
     * Curso al que pertenece el material
     */
    public function course()
    {
        return $this->belongsTo(AcademyCourse::class, 'course_id');
    }

    /**
     * Obtener la URL completa del archivo
     */
    public function getFileUrlAttribute()
    {
        return url($this->file_path);
    }

    /**
     * Obtener el nombre para mostrar (display_name o file_name)
     */
    public function getDisplayNameOrFileNameAttribute()
    {
        return $this->display_name ?? $this->file_name;
    }

    /**
     * Obtener el tamaño del archivo formateado
     */
    public function getFormattedFileSizeAttribute()
    {
        if (!$this->file_size) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->file_size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }
}

