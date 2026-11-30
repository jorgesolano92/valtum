<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Models\AcademyStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class AcademyStudentController extends ApiController
{
    /**
     * Listar todos los estudiantes
     */
    public function listAll(Request $request)
    {
        $query = AcademyStudent::with('user', 'courses');

        // Búsqueda
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                  ->orWhere('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%");
            });
        }

        // Ordenamiento
        $orderBy = $request->get('order_by', 'created_at');
        $orderDir = $request->get('order_dir', 'desc');
        $query->orderBy($orderBy, $orderDir);

        $total = $query->count();
        $students = $query->paginate($request->get('per_page', 15));

        $this->response = $students;
        $this->total = $total;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener detalle de un estudiante
     */
    public function detail($id)
    {
        $student = AcademyStudent::with(['user', 'courses.tags', 'views.course', 'payments.course'])
            ->find($id);

        if (!$student) {
            $this->messages[] = 'Estudiante no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $this->response = $student;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Crear estudiante
     */
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:academy_students,email',
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'password' => 'required|string|min:6',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $student = AcademyStudent::create($request->only([
                'email', 'firstname', 'lastname', 'password', 'user_id'
            ]));

            $this->response = $student;
            $this->messages[] = 'Estudiante creado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al crear estudiante: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Editar estudiante
     */
    public function edit(Request $request, $id)
    {
        $student = AcademyStudent::find($id);

        if (!$student) {
            $this->messages[] = 'Estudiante no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $validator = Validator::make($request->all(), [
            'email' => 'email|unique:academy_students,email,' . $id,
            'firstname' => 'string|max:255',
            'lastname' => 'string|max:255',
            'password' => 'nullable|string|min:6',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $data = $request->only(['email', 'firstname', 'lastname', 'user_id']);
            if ($request->has('password')) {
                $data['password'] = $request->password;
            }

            $student->update($data);

            $this->response = $student;
            $this->messages[] = 'Estudiante actualizado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al actualizar estudiante: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Eliminar estudiante
     */
    public function delete($id)
    {
        $student = AcademyStudent::find($id);

        if (!$student) {
            $this->messages[] = 'Estudiante no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        try {
            $student->delete();
            $this->messages[] = 'Estudiante eliminado correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al eliminar estudiante: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Obtener cursos de un estudiante
     */
    public function studentCourses($id)
    {
        $student = AcademyStudent::with('courses.tags')->find($id);

        if (!$student) {
            $this->messages[] = 'Estudiante no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $this->response = $student->courses;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener visualizaciones de un estudiante
     */
    public function studentViews($id)
    {
        $student = AcademyStudent::with('views.course')->find($id);

        if (!$student) {
            $this->messages[] = 'Estudiante no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $this->response = $student->views;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }
}

