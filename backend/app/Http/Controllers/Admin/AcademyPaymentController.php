<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiController;
use App\Models\AcademyPayment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class AcademyPaymentController extends ApiController
{
    /**
     * Listar todos los pagos
     */
    public function listAll(Request $request)
    {
        $query = AcademyPayment::with(['student', 'course']);

        // Filtrar por estudiante
        if ($request->has('student_id')) {
            $query->where('student_id', $request->get('student_id'));
        }

        // Filtrar por curso
        if ($request->has('course_id')) {
            $query->where('course_id', $request->get('course_id'));
        }

        // Filtrar por estado
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Ordenamiento
        $orderBy = $request->get('order_by', 'created_at');
        $orderDir = $request->get('order_dir', 'desc');
        $query->orderBy($orderBy, $orderDir);

        $total = $query->count();
        $payments = $query->paginate($request->get('per_page', 15));

        $this->response = $payments;
        $this->total = $total;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }

    /**
     * Obtener detalle de un pago
     */
    public function detail($id)
    {
        $payment = AcademyPayment::with(['student', 'course'])->find($id);

        if (!$payment) {
            $this->messages[] = 'Pago no encontrado';
            $this->code = ResponseAlias::HTTP_NOT_FOUND;
            return $this->sendResponse();
        }

        $this->response = $payment;
        $this->code = ResponseAlias::HTTP_OK;
        return $this->sendResponse();
    }
}

