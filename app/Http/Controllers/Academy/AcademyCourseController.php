<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\ApiController;
use App\Models\AcademyCourse;
use App\Models\AcademyCourseView;
use App\Models\AcademyStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class AcademyCourseController extends ApiController
{
    /**
     * Registrar visualización de un curso
     */
    public function recordView(Request $request, $courseId)
    {
        try {
            // Autenticar usando el mismo método que en AcademyPaymentController
            $authHeader = $request->header('authorization');
            if (!$authHeader) {
                $this->messages[] = 'Usuario no autorizado - Token no proporcionado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            if (empty($token)) {
                $this->messages[] = 'Usuario no autorizado - Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            $student = AcademyStudent::find($userId);

            if (!$student) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Verificar que el estudiante tiene acceso al curso
            if (!$student->hasAccessToCourse($courseId)) {
                $this->messages[] = 'No tienes acceso a este curso';
                $this->code = ResponseAlias::HTTP_FORBIDDEN;
                return $this->sendResponse();
            }

            $validator = Validator::make($request->all(), [
                'progress_percentage' => 'nullable|integer|min:0|max:100',
                'last_position' => 'nullable|integer|min:0',
            ]);

            if ($validator->fails()) {
                $this->messages = $validator->errors()->all();
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Verificar si ya existe un registro
            $existingView = AcademyCourseView::where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->first();

            if ($existingView) {
                // Actualizar registro existente
                $existingView->viewed_at = now();
                $existingView->progress_percentage = $request->get('progress_percentage', $existingView->progress_percentage);
                $existingView->last_position = $request->get('last_position', $existingView->last_position);
                $existingView->save();
            } else {
                // Crear nuevo registro de visualización
                AcademyCourseView::create([
                    'student_id' => $student->id,
                    'course_id' => $courseId,
                    'viewed_at' => now(),
                    'progress_percentage' => $request->get('progress_percentage', 0),
                    'last_position' => $request->get('last_position', 0),
                ]);
            }

            $this->messages[] = 'Visualización registrada correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (JWTException $e) {
            $this->messages[] = 'Usuario no autorizado - Token inválido';
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al registrar visualización: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Obtener progreso del estudiante en un curso
     */
    public function getProgress($courseId)
    {
        try {
            // Autenticar usando el mismo método que en AcademyPaymentController
            $authHeader = request()->header('authorization');
            if (!$authHeader) {
                $this->messages[] = 'Usuario no autorizado - Token no proporcionado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            if (empty($token)) {
                $this->messages[] = 'Usuario no autorizado - Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            $student = AcademyStudent::find($userId);

            if (!$student) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $view = AcademyCourseView::where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->orderBy('viewed_at', 'desc')
                ->first();

            if ($view) {
                $this->response = [
                    'progress_percentage' => $view->progress_percentage,
                    'last_position' => $view->last_position,
                    'last_viewed_at' => $view->viewed_at,
                ];
            } else {
                $this->response = [
                    'progress_percentage' => 0,
                    'last_position' => 0,
                    'last_viewed_at' => null,
                ];
            }

            $this->code = ResponseAlias::HTTP_OK;
        } catch (JWTException $e) {
            $this->messages[] = 'Usuario no autorizado - Token inválido';
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al obtener progreso';
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Obtener mis cursos (estudiante autenticado)
     */
    public function myCourses()
    {
        try {
            // Autenticar usando el mismo método que en AcademyPaymentController
            $authHeader = request()->header('authorization');
            if (!$authHeader) {
                $this->messages[] = 'Usuario no autorizado - Token no proporcionado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            if (empty($token)) {
                $this->messages[] = 'Usuario no autorizado - Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            $student = AcademyStudent::find($userId);

            if (!$student) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Obtener cursos donde el estudiante esté relacionado (cualquier payment_status: 'paid', 'free', o null)
            $courses = $student->courses()
                ->with('tags')
                ->orderBy('academy_courses.order', 'asc')
                ->get();

            // Añadir información de progreso
            foreach ($courses as $course) {
                $view = $student->views()
                    ->where('course_id', $course->id)
                    ->orderBy('viewed_at', 'desc')
                    ->first();
                
                $course->progress_percentage = $view ? $view->progress_percentage : 0;
                $course->last_position = $view ? $view->last_position : 0;
                $course->payment_status = $course->pivot->payment_status ?? null;
            }

            $this->response = $courses;
            $this->code = ResponseAlias::HTTP_OK;
        } catch (JWTException $e) {
            $this->messages[] = 'Usuario no autorizado - Token inválido';
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al obtener cursos';
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Agregar curso a Mis Cursos (para cursos gratis)
     */
    public function addToMyCourses($courseId)
    {
        try {
            // Autenticar usando el mismo método que en AcademyPaymentController
            $authHeader = request()->header('authorization');
            if (!$authHeader) {
                $this->messages[] = 'Usuario no autorizado - Token no proporcionado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            if (empty($token)) {
                $this->messages[] = 'Usuario no autorizado - Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            $student = AcademyStudent::find($userId);

            if (!$student) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Verificar que el curso existe
            $course = AcademyCourse::find($courseId);
            if (!$course) {
                $this->messages[] = 'Curso no encontrado';
                $this->code = ResponseAlias::HTTP_NOT_FOUND;
                return $this->sendResponse();
            }

            // Verificar si el curso ya está agregado
            $exists = $student->courses()->where('academy_courses.id', $courseId)->exists();
            if ($exists) {
                $this->messages[] = 'El curso ya está en tus cursos';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Agregar el curso a Mis Cursos
            // Para cursos gratis, usamos payment_status: 'free'
            // Para cursos pagados, esto solo funciona si ya fue comprado
            $paymentStatus = $course->is_free ? 'free' : null;
            
            if (!$course->is_free) {
                // Si es de pago, verificar que esté comprado
                $isPaid = $student->courses()
                    ->where('academy_courses.id', $courseId)
                    ->where('academy_student_courses.payment_status', 'paid')
                    ->exists();
                
                if (!$isPaid) {
                    $this->messages[] = 'Debes comprar el curso antes de agregarlo a tus cursos';
                    $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                    return $this->sendResponse();
                }
                $paymentStatus = 'paid';
            }

            // Insertar en la tabla pivot
            DB::table('academy_student_courses')->insert([
                'student_id' => $student->id,
                'course_id' => $courseId,
                'payment_status' => $paymentStatus,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->messages[] = 'Curso agregado a tus cursos';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (JWTException $e) {
            $this->messages[] = 'Usuario no autorizado - Token inválido';
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        } catch (\Exception $e) {
            \Log::error('Error al agregar curso a Mis Cursos: ' . $e->getMessage());
            $this->messages[] = 'Error al agregar curso';
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }
}

