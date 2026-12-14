<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\ApiController;
use App\Http\Resources\AuctionResourceWeb;
use App\Http\Resources\ActiveImagesResource;
use App\Models\AcademyCourse;
use App\Models\AcademyStudent;
use App\Models\AcademyCourseRating;
use App\Models\Auction;
use App\Models\AuctionStatus;
use App\Models\ActiveImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use JWTAuth;

class AcademyController extends ApiController
{
    /**
     * Listar todos los cursos disponibles
     */
    public function listCourses(Request $request)
    {
        $query = AcademyCourse::with('tags')->active()->orderBy('order', 'asc');

        // Filtrar por tags si se proporciona
        if ($request->has('tags') || $request->has('tag')) {
            $tagsParam = $request->get('tags', $request->get('tag', ''));
            if (!empty($tagsParam)) {
                // Si viene como string separado por comas, convertirlo a array
                $tags = is_array($tagsParam) ? $tagsParam : explode(',', $tagsParam);
                $tags = array_filter(array_map('trim', $tags)); // Limpiar y filtrar vacíos
                
                if (!empty($tags)) {
                    $query->whereHas('tags', function($q) use ($tags) {
                        $q->whereIn('tag_name', $tags);
                    });
                }
            }
        }

        // Búsqueda por texto en título o descripción
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $courses = $query->get();

        // Calcular promedio y conteo de valoraciones, y conteo de visualizaciones para cada curso
        foreach ($courses as $course) {
            $ratings = AcademyCourseRating::where('course_id', $course->id)->get();
            $course->average_rating = $ratings->count() > 0 ? round($ratings->avg('rating'), 1) : 0;
            $course->ratings_count = $ratings->count();
            
            // Contar estudiantes únicos que han visualizado el curso
            $course->views_count = \App\Models\AcademyCourseView::where('course_id', $course->id)
                ->select('student_id')
                ->distinct()
                ->count();
        }

        // Si el usuario está autenticado como estudiante, añadir información de acceso
        try {
            $authHeader = $request->header('authorization');
            if ($authHeader) {
                $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
                if (!empty($token)) {
                    $payload = JWTAuth::setToken($token)->getPayload();
                    $userId = $payload->get('sub');
                    $student = AcademyStudent::find($userId);
                    
                    if ($student) {
                        foreach ($courses as $course) {
                            // Verificar directamente en la tabla pivot
                            $course->is_purchased = DB::table('academy_student_courses')
                                ->where('student_id', $student->id)
                                ->where('course_id', $course->id)
                                ->where('payment_status', 'paid')
                                ->exists();
                            
                            $course->has_access = $course->is_free || $course->is_purchased;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // Si no está autenticado o hay error, no añadir información de acceso
        }

        $this->response = $courses;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener detalle de un curso
     */
    public function courseDetail(Request $request, $id)
    {
        $course = AcademyCourse::with(['tags', 'materials', 'ratings.student'])->find($id);

        if (!$course) {
            $this->messages[] = 'Curso no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        // Si el usuario está autenticado, añadir información de acceso y progreso
        try {
            $authHeader = $request->header('authorization');
            if ($authHeader) {
                $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
                if (!empty($token)) {
                    $payload = JWTAuth::setToken($token)->getPayload();
                    $userId = $payload->get('sub');
                    $student = AcademyStudent::find($userId);
                    
                    if ($student) {
                        // Verificar directamente en la tabla pivot
                        $pivotCheck = DB::table('academy_student_courses')
                            ->where('student_id', $student->id)
                            ->where('course_id', $course->id)
                            ->where('payment_status', 'paid')
                            ->exists();
                        
                        \Log::info('Verificando acceso curso ID: ' . $course->id . ', Student ID: ' . $student->id . ', Pivot check: ' . ($pivotCheck ? 'true' : 'false'));
                        
                        $course->has_access = $student->hasAccessToCourse($course->id);
                        $course->is_purchased = $pivotCheck;
                        
                        // Verificar si el curso está en Mis Cursos (cualquier payment_status)
                        $course->is_in_my_courses = DB::table('academy_student_courses')
                            ->where('student_id', $student->id)
                            ->where('course_id', $course->id)
                            ->exists();
                        
                        // Obtener última visualización y progreso
                        $view = $student->views()
                            ->where('course_id', $course->id)
                            ->orderBy('viewed_at', 'desc')
                            ->first();
                        
                        if ($view) {
                            $course->last_progress = $view->progress_percentage;
                            $course->last_position = $view->last_position;
                        } else {
                            $course->last_progress = 0;
                            $course->last_position = 0;
                        }

                        // Obtener valoración del usuario actual si existe
                        $userRating = AcademyCourseRating::where('course_id', $course->id)
                            ->where('student_id', $student->id)
                            ->first();
                        if ($userRating) {
                            $course->user_rating = [
                                'id' => $userRating->id,
                                'rating' => $userRating->rating,
                                'comment' => $userRating->comment,
                                'created_at' => $userRating->created_at,
                            ];
                        }
                    } else {
                        $course->has_access = false;
                        $course->is_purchased = false;
                    }
                } else {
                    $course->has_access = false;
                    $course->is_purchased = false;
                }
            } else {
                $course->has_access = false;
                $course->is_purchased = false;
            }
        } catch (\Exception $e) {
            // Si no está autenticado o hay error, no tiene acceso
            $course->has_access = false;
            $course->is_purchased = false;
        }

        // Calcular promedio de valoraciones
        if ($course->ratings && $course->ratings->count() > 0) {
            $course->average_rating = $course->ratings->avg('rating');
        } else {
            $course->average_rating = 0;
        }

        // Formatear valoraciones para la respuesta
        $formattedRatings = [];
        if ($course->ratings && $course->ratings->count() > 0) {
            $formattedRatings = $course->ratings->map(function($rating) {
                $studentName = 'Estudiante';
                if ($rating->student) {
                    $firstName = trim($rating->student->firstname ?? '');
                    $lastName = trim($rating->student->lastname ?? '');
                    $studentName = trim($firstName . ' ' . $lastName);
                    if (empty($studentName)) {
                        $studentName = $rating->student->email ?? 'Estudiante';
                    }
                }
                return [
                    'id' => $rating->id,
                    'rating' => $rating->rating,
                    'comment' => $rating->comment,
                    'student_name' => $studentName,
                    'created_at' => $rating->created_at,
                ];
            })->values()->toArray();
        }

        // Convertir el modelo a array y reemplazar las valoraciones con las formateadas
        $courseArray = $course->toArray();
        $courseArray['ratings'] = $formattedRatings;
        
        $this->response = $courseArray;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener todos los tags disponibles
     */
    public function listTags()
    {
        $tags = \App\Models\AcademyCourseTag::distinct()
            ->pluck('tag_name')
            ->filter(function($tag) {
                return !empty($tag) && trim($tag) !== '';
            })
            ->sort()
            ->values();

        $this->response = $tags;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener oportunidades (auctions) accesibles para el estudiante
     * Solo muestra auctions que requieren estar registrado en la academia
     */
    public function listOpportunities(Request $request)
    {
        try {
            $authHeader = $request->header('authorization');
            if (!$authHeader) {
                $this->messages[] = 'No autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            if (empty($token)) {
                $this->messages[] = 'Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $payload = JWTAuth::setToken($token)->getPayload();
            $studentId = $payload->get('sub');
            $student = AcademyStudent::find($studentId);

            if (!$student) {
                $this->messages[] = 'Estudiante no encontrado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Obtener auctions que requieren estar registrado en la academia
            // Solo auctions cuyo active tenga requires_academy_access = true
            $auctions = Auction::with(['bids', 'last_bid', 'offers', 'last_offer'])
                ->join('actives', 'auctions.active_id', '=', 'actives.id')
                ->where('actives.requires_academy_access', '=', true)
                ->when(Auction::hasPrivateColumns(), fn ($q) => $q->where('auctions.is_private', false))
                ->whereIn('auctions.auction_status_id', [
                    AuctionStatus::ONGOING,
                    AuctionStatus::SOON,
                    AuctionStatus::ARCHIVED,
                ])
                ->select('auctions.*')
                ->orderBy('auctions.start_date', 'desc')
                ->get();

            // Obtener los datos adicionales necesarios en una sola query
            $auctionIds = $auctions->pluck('id');
            $additionalData = \DB::table('auctions')
                ->select('auctions.id', 
                    'auction_statuses.name as status', 
                    'auction_types.name as type',
                    'provinces.name as province',
                    'actives.city',
                    'actives.address')
                ->join('actives', 'auctions.active_id', '=', 'actives.id')
                ->join('auction_statuses', 'auctions.auction_status_id', '=', 'auction_statuses.id')
                ->join('auction_types', 'auctions.auction_type_id', '=', 'auction_types.id')
                ->join('provinces', 'actives.province_id', '=', 'provinces.id')
                ->whereIn('auctions.id', $auctionIds)
                ->get()
                ->keyBy('id');

            // Formatear datos para la respuesta
            $formattedAuctions = $auctions->map(function($auction) use ($request, $additionalData) {
                // Agregar los datos adicionales
                $extraData = $additionalData->get($auction->id);
                
                // Obtener imágenes del active
                $images = ActiveImagesResource::collection(
                    ActiveImages::with('image')
                        ->where("active_images.active_id", "=", $auction->active_id)
                        ->get()
                )->toArray($request);
                
                // Construir el array de respuesta similar a AuctionResourceWeb
                $result = array_merge(
                    $auction->toArray(),
                    [
                        'status' => $extraData->status ?? null,
                        'type' => $extraData->type ?? null,
                        'province' => $extraData->province ?? null,
                        'city' => $extraData->city ?? null,
                        'address' => $extraData->address ?? null,
                        'images' => $images,
                        'favorite' => null, // Para la academia no necesitamos favoritos por ahora
                    ]
                );
                
                return $result;
            });

            $this->response = $formattedAuctions;
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al obtener oportunidades: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Crear o actualizar valoración de un curso
     */
    public function submitRating(Request $request, $courseId)
    {
        try {
            $authHeader = $request->header('authorization');
            if (!$authHeader) {
                $this->messages[] = 'No autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            if (empty($token)) {
                $this->messages[] = 'Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $payload = JWTAuth::setToken($token)->getPayload();
            $studentId = $payload->get('sub');
            $student = AcademyStudent::find($studentId);

            if (!$student) {
                $this->messages[] = 'Estudiante no encontrado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Validar datos
            $validator = Validator::make($request->all(), [
                'rating' => 'required|integer|min:1|max:5',
                'comment' => 'nullable|string|max:1000',
            ]);

            if ($validator->fails()) {
                $this->messages = $validator->errors()->all();
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Verificar que el curso existe
            $course = AcademyCourse::find($courseId);
            if (!$course) {
                $this->messages[] = 'Curso no encontrado';
                $this->code = ResponseAlias::HTTP_NOT_FOUND;
                return $this->sendResponse();
            }

            // Verificar que el estudiante tiene acceso al curso
            if (!$student->hasAccessToCourse($courseId)) {
                $this->messages[] = 'Debes tener acceso al curso para valorarlo';
                $this->code = ResponseAlias::HTTP_FORBIDDEN;
                return $this->sendResponse();
            }

            // Buscar valoración existente
            $rating = AcademyCourseRating::where('course_id', $courseId)
                ->where('student_id', $studentId)
                ->first();

            if ($rating) {
                // Actualizar valoración existente
                $rating->rating = $request->input('rating');
                $rating->comment = $request->input('comment');
                $rating->save();
                $this->messages[] = 'Valoración actualizada correctamente';
            } else {
                // Crear nueva valoración
                $rating = AcademyCourseRating::create([
                    'course_id' => $courseId,
                    'student_id' => $studentId,
                    'rating' => $request->input('rating'),
                    'comment' => $request->input('comment'),
                ]);
                $this->messages[] = 'Valoración enviada correctamente';
            }

            // Cargar relación con estudiante para la respuesta
            $rating->load('student');
            
            $studentName = 'Estudiante';
            if ($rating->student) {
                $firstName = trim($rating->student->firstname ?? '');
                $lastName = trim($rating->student->lastname ?? '');
                $studentName = trim($firstName . ' ' . $lastName);
                if (empty($studentName)) {
                    $studentName = $rating->student->email ?? 'Estudiante';
                }
            }
            
            $this->response = [
                'id' => $rating->id,
                'rating' => $rating->rating,
                'comment' => $rating->comment,
                'student_name' => $studentName,
                'created_at' => $rating->created_at,
            ];
            
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al guardar valoración: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
            \Log::error('Error en submitRating: ' . $e->getMessage());
        }

        return $this->sendResponse();
    }
}

