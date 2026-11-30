<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Models\AcademyCourse;
use App\Models\AcademyCourseTag;
use App\Models\AcademyCourseMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class AcademyCourseController extends ApiController
{
    /**
     * Listar todos los cursos
     */
    public function listAll(Request $request)
    {
        $query = AcademyCourse::with('tags');

        // Búsqueda
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filtrar por activos
        if ($request->has('active')) {
            $query->where('is_active', $request->get('active'));
        }

        // Ordenamiento
        $orderBy = $request->get('order_by', 'order');
        $orderDir = $request->get('order_dir', 'asc');
        $query->orderBy($orderBy, $orderDir);

        $total = $query->count();
        $courses = $query->paginate($request->get('per_page', 15));

        // Agregar estadísticas a cada curso
        $courses->getCollection()->transform(function ($course) {
            $course->stats = [
                'total_students' => $course->students()->count(),
                'total_views' => $course->views()->count(),
                'total_paid' => $course->payments()->where('status', 'succeeded')->count(),
                'total_revenue' => $course->payments()->where('status', 'succeeded')->sum('amount') ?? 0,
            ];
            return $course;
        });

        $this->response = $courses;
        $this->total = $total;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener detalle de un curso
     */
    public function detail($id)
    {
        $course = AcademyCourse::with(['tags', 'students', 'views.student', 'payments', 'materials'])
            ->find($id);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        // Estadísticas
        $course->stats = [
            'total_students' => $course->students()->count(),
            'total_views' => $course->views()->count(),
            'total_paid' => $course->payments()->where('status', 'succeeded')->count(),
            'total_revenue' => $course->payments()->where('status', 'succeeded')->sum('amount'),
        ];

        $this->response = $course;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Crear curso
     */
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|image|max:2048',
            'video' => 'nullable|mimes:mp4,avi,mov,wmv,flv|max:51200', // 50MB max
            'video_url' => 'nullable|url',
            'price' => 'nullable|numeric|min:0',
            'is_free' => 'boolean',
            'order' => 'nullable|integer',
            'is_active' => 'boolean',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $data = $request->only([
                'title', 'description', 'price', 'is_free', 'order', 'is_active', 'video_url'
            ]);

            // Subir thumbnail - guardar directamente en public/academy/thumbnails
            if ($request->hasFile('thumbnail')) {
                $thumbnail = $request->file('thumbnail');
                $thumbnailName = Str::random(40) . '.' . $thumbnail->getClientOriginalExtension();
                $thumbnailPath = 'academy/thumbnails/' . $thumbnailName;
                
                // Crear directorio si no existe
                if (!file_exists(public_path('academy/thumbnails'))) {
                    mkdir(public_path('academy/thumbnails'), 0755, true);
                }
                
                $thumbnail->move(public_path('academy/thumbnails'), $thumbnailName);
                $data['thumbnail_path'] = $thumbnailPath;
            }

            // Subir video - guardar directamente en public/academy/videos
            if ($request->hasFile('video')) {
                $video = $request->file('video');
                $videoName = Str::random(40) . '.' . $video->getClientOriginalExtension();
                $videoPath = 'academy/videos/' . $videoName;
                
                // Crear directorio si no existe
                if (!file_exists(public_path('academy/videos'))) {
                    mkdir(public_path('academy/videos'), 0755, true);
                }
                
                $video->move(public_path('academy/videos'), $videoName);
                $data['video_path'] = $videoPath;
            }

            // Determinar si es gratis
            if (!isset($data['is_free'])) {
                $data['is_free'] = empty($data['price']) || $data['price'] == 0;
            }

            $course = AcademyCourse::create($data);

            // Añadir tags
            if ($request->has('tags') && is_array($request->tags)) {
                foreach ($request->tags as $tagName) {
                    if (!empty(trim($tagName))) {
                        AcademyCourseTag::create([
                            'course_id' => $course->id,
                            'tag_name' => trim($tagName),
                        ]);
                    }
                }
            }

            $course->load('tags');

            $this->response = $course;
            $this->messages[] = 'Curso creado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al crear curso: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Editar curso
     */
    public function edit(Request $request, $id)
    {
        $course = AcademyCourse::find($id);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $validator = Validator::make($request->all(), [
            'title' => 'string|max:255',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|image|max:2048',
            'video' => 'nullable|mimes:mp4,avi,mov,wmv,flv|max:51200',
            'video_url' => 'nullable|url',
            'price' => 'nullable|numeric|min:0',
            'is_free' => 'boolean',
            'order' => 'nullable|integer',
            'is_active' => 'boolean',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $data = $request->only([
                'title', 'description', 'price', 'is_free', 'order', 'is_active', 'video_url'
            ]);

            // Actualizar thumbnail
            if ($request->hasFile('thumbnail')) {
                // Eliminar thumbnail anterior si existe
                if ($course->thumbnail_path && file_exists(public_path($course->thumbnail_path))) {
                    unlink(public_path($course->thumbnail_path));
                }
                
                $thumbnail = $request->file('thumbnail');
                $thumbnailName = Str::random(40) . '.' . $thumbnail->getClientOriginalExtension();
                $thumbnailPath = 'academy/thumbnails/' . $thumbnailName;
                
                // Crear directorio si no existe
                if (!file_exists(public_path('academy/thumbnails'))) {
                    mkdir(public_path('academy/thumbnails'), 0755, true);
                }
                
                $thumbnail->move(public_path('academy/thumbnails'), $thumbnailName);
                $data['thumbnail_path'] = $thumbnailPath;
            }

            // Actualizar video
            if ($request->hasFile('video')) {
                // Eliminar video anterior si existe
                if ($course->video_path && file_exists(public_path($course->video_path))) {
                    unlink(public_path($course->video_path));
                }
                
                $video = $request->file('video');
                $videoName = Str::random(40) . '.' . $video->getClientOriginalExtension();
                $videoPath = 'academy/videos/' . $videoName;
                
                // Crear directorio si no existe
                if (!file_exists(public_path('academy/videos'))) {
                    mkdir(public_path('academy/videos'), 0755, true);
                }
                
                $video->move(public_path('academy/videos'), $videoName);
                $data['video_path'] = $videoPath;
            }

            // Determinar si es gratis
            if (!isset($data['is_free'])) {
                $data['is_free'] = empty($data['price']) || $data['price'] == 0;
            }

            $course->update($data);

            // Actualizar tags: siempre eliminar todos primero, luego crear los nuevos si se proporcionan
            // Si no se envía el campo tags o viene vacío, simplemente se eliminan todos
            $course->tags()->delete();
            
            // Crear nuevos tags solo si el campo está presente y tiene elementos
            if ($request->has('tags') && is_array($request->tags) && count($request->tags) > 0) {
                foreach ($request->tags as $tagName) {
                    if (!empty(trim($tagName))) {
                        AcademyCourseTag::create([
                            'course_id' => $course->id,
                            'tag_name' => trim($tagName),
                        ]);
                    }
                }
            }

            $course->load('tags');

            $this->response = $course;
            $this->messages[] = 'Curso actualizado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al actualizar curso: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Eliminar curso
     */
    public function delete($id)
    {
        $course = AcademyCourse::find($id);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        try {
            // Cargar relación de materiales
            $course->load('materials');
            
            // Eliminar archivos del curso
            if ($course->thumbnail_path && file_exists(public_path($course->thumbnail_path))) {
                unlink(public_path($course->thumbnail_path));
            }
            if ($course->video_path && file_exists(public_path($course->video_path))) {
                unlink(public_path($course->video_path));
            }

            // Eliminar materiales de apoyo (se eliminarán automáticamente por cascade delete)
            if ($course->materials) {
                foreach ($course->materials as $material) {
                    if ($material->file_path && file_exists(public_path($material->file_path))) {
                        unlink(public_path($material->file_path));
                    }
                }
            }

            $course->delete();
            $this->messages[] = 'Curso eliminado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al eliminar curso: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Obtener visualizaciones de un curso
     */
    public function courseViews($id)
    {
        $course = AcademyCourse::with('views.student')->find($id);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $this->response = $course->views;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Subir archivo de material de apoyo a un curso
     */
    public function uploadMaterial(Request $request, $id)
    {
        $course = AcademyCourse::find($id);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:51200', // 50MB máximo
            'display_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();
            
            // Generar nombre único para el archivo
            $fileName = Str::random(40) . '.' . $extension;
            $filePath = 'academy/materials/' . $fileName;
            
            // Crear directorio si no existe
            if (!file_exists(public_path('academy/materials'))) {
                mkdir(public_path('academy/materials'), 0755, true);
            }
            
            // Mover archivo
            $file->move(public_path('academy/materials'), $fileName);
            
            // Crear registro en la base de datos
            $material = AcademyCourseMaterial::create([
                'course_id' => $course->id,
                'file_name' => $originalName,
                'file_path' => $filePath,
                'file_type' => $mimeType,
                'file_extension' => $extension,
                'file_size' => $fileSize,
                'display_name' => $request->input('display_name'),
                'description' => $request->input('description'),
                'order' => $request->input('order', 0),
            ]);

            $this->response = $material;
            $this->messages[] = 'Archivo subido correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al subir archivo: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Eliminar archivo de material de apoyo
     */
    public function deleteMaterial($courseId, $materialId)
    {
        $course = AcademyCourse::find($courseId);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $material = AcademyCourseMaterial::where('course_id', $courseId)
            ->where('id', $materialId)
            ->first();

        if (!$material) {
            $this->messages[] = 'Material no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        try {
            // Eliminar archivo físico
            if ($material->file_path && file_exists(public_path($material->file_path))) {
                unlink(public_path($material->file_path));
            }

            // Eliminar registro
            $material->delete();

            $this->messages[] = 'Material eliminado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al eliminar material: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Actualizar información de un material (sin cambiar el archivo)
     */
    public function updateMaterial(Request $request, $courseId, $materialId)
    {
        $course = AcademyCourse::find($courseId);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $material = AcademyCourseMaterial::where('course_id', $courseId)
            ->where('id', $materialId)
            ->first();

        if (!$material) {
            $this->messages[] = 'Material no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $validator = Validator::make($request->all(), [
            'display_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $material->update($request->only(['display_name', 'description']));

            $this->response = $material;
            $this->messages[] = 'Material actualizado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al actualizar material: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }
}

