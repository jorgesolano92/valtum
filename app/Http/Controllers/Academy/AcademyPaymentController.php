<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\ApiController;
use App\Models\AcademyCourse;
use App\Models\AcademyPayment;
use App\Models\AcademyStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Webhook;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\SignatureVerificationException;

class AcademyPaymentController extends ApiController
{
    /**
     * Simular pago (para testing)
     */
    public function simulatePayment(Request $request, $courseId)
    {
        try {
            // Obtener token del header
            $authHeader = $request->header('authorization');
            
            if (!$authHeader) {
                \Log::error('No se recibió header Authorization en simulatePayment');
                $this->messages[] = 'No autenticado - Token no proporcionado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Remover "Bearer " si existe
            $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            
            if (empty($token)) {
                \Log::error('Token vacío después de remover Bearer');
                $this->messages[] = 'No autenticado - Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            \Log::info('Intentando autenticar token para simulatePayment, longitud token: ' . strlen($token));
            
            // Autenticar con JWT - obtener el payload primero
            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub'); // El subject (ID del usuario)
            
            \Log::info('User ID del token: ' . $userId);
            
            // Buscar directamente en AcademyStudent usando el ID del token
            $student = AcademyStudent::find($userId);
            
            \Log::info('Resultado búsqueda AcademyStudent: ' . ($student ? 'encontrado (ID: ' . $student->id . ')' : 'no encontrado'));
            
            if (!$student) {
                \Log::error('No se encontró AcademyStudent con ID: ' . $userId);
                $this->messages[] = 'No autenticado - Usuario no encontrado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $course = AcademyCourse::find($courseId);

            if (!$course) {
                $this->messages[] = 'Curso no encontrado';
                $this->code = ResponseAlias::HTTP_NOT_FOUND;
                return $this->sendResponse();
            }

            // Verificar si ya tiene el curso
            $hasCourse = $student->courses()
                ->where('academy_courses.id', $courseId)
                ->where('academy_student_courses.payment_status', 'paid')
                ->exists();

            if ($hasCourse) {
                $this->messages[] = 'Ya tienes este curso comprado';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Crear pago simulado directamente exitoso
            $payment = AcademyPayment::create([
                'student_id' => $student->id,
                'course_id' => $courseId,
                'stripe_payment_intent_id' => 'pi_simulated_' . uniqid() . '_' . time(),
                'amount' => $course->price,
                'currency' => 'EUR',
                'status' => 'succeeded',
                'paid_at' => now(),
            ]);

            // Asociar el curso al estudiante (usar updateOrInsert para asegurar que se guarde)
            DB::table('academy_student_courses')
                ->updateOrInsert(
                    [
                        'student_id' => $student->id,
                        'course_id' => $courseId,
                    ],
                    [
                        'payment_status' => 'paid',
                        'stripe_payment_intent_id' => $payment->stripe_payment_intent_id,
                        'purchased_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            
            // Verificar que se guardó correctamente
            $verifyPurchase = DB::table('academy_student_courses')
                ->where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->where('payment_status', 'paid')
                ->first();
            
            \Log::info('Verificación después de guardar - Student ID: ' . $student->id . ', Course ID: ' . $courseId);
            \Log::info('Registro encontrado: ' . json_encode($verifyPurchase));

            $this->response = [
                'success' => true,
                'payment' => $payment,
                'course' => $course,
            ];
            $this->messages[] = 'Pago simulado exitosamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (JWTException $e) {
            // Log del error para debugging
            \Log::error('JWT Error en simulatePayment: ' . $e->getMessage());
            $this->messages[] = 'No autenticado - Token inválido o expirado';
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        } catch (\Exception $e) {
            // Log del error para debugging
            \Log::error('Error en simulatePayment: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            $this->messages[] = 'Error al simular pago: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Obtener estudiante autenticado
     */
    private function getAuthenticatedStudent()
    {
        $authHeader = request()->header('authorization');
        
        if (!$authHeader) {
            return null;
        }

        $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
        
        if (empty($token)) {
            return null;
        }

        try {
            $payload = JWTAuth::setToken($token)->getPayload();
            $userId = $payload->get('sub');
            return AcademyStudent::find($userId);
        } catch (\Exception $e) {
            \Log::error('Error al autenticar estudiante: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Crear PaymentIntent de Stripe
     */
    public function createPaymentIntent(Request $request, $courseId)
    {
        try {
            // Configurar Stripe
            Stripe::setApiKey(config('services.stripe.secret'));

            $student = $this->getAuthenticatedStudent();
            
            if (!$student) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $course = AcademyCourse::find($courseId);

            if (!$course) {
                $this->messages[] = 'Curso no encontrado';
                $this->code = ResponseAlias::HTTP_NOT_FOUND;
                return $this->sendResponse();
            }

            if ($course->is_free) {
                $this->messages[] = 'Este curso es gratis';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Verificar si ya tiene el curso
            $hasCourse = $student->courses()
                ->where('academy_courses.id', $courseId)
                ->where('academy_student_courses.payment_status', 'paid')
                ->exists();

            if ($hasCourse) {
                $this->messages[] = 'Ya tienes este curso comprado';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Convertir precio a centavos (Stripe usa centavos)
            $amountInCents = (int)($course->price * 100);

            // Crear PaymentIntent
            $paymentIntent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => 'eur',
                'metadata' => [
                    'student_id' => $student->id,
                    'course_id' => $courseId,
                    'course_title' => $course->title,
                ],
                'description' => 'Curso: ' . $course->title,
            ]);

            $this->response = [
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
            ];
            $this->code = ResponseAlias::HTTP_OK;
        } catch (ApiErrorException $e) {
            \Log::error('Error de Stripe al crear PaymentIntent: ' . $e->getMessage());
            $this->messages[] = 'Error al crear el pago: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        } catch (\Exception $e) {
            \Log::error('Error al crear PaymentIntent: ' . $e->getMessage());
            $this->messages[] = 'Error al procesar la solicitud';
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Confirmar pago y registrar en la base de datos
     */
    public function confirmPayment(Request $request, $courseId)
    {
        try {
            // Configurar Stripe
            Stripe::setApiKey(config('services.stripe.secret'));

            $student = $this->getAuthenticatedStudent();
            
            if (!$student) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $validator = Validator::make($request->all(), [
                'payment_intent_id' => 'required|string',
            ]);

            if ($validator->fails()) {
                $this->messages = $validator->errors()->all();
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            $paymentIntentId = $request->input('payment_intent_id');

            // Verificar el PaymentIntent en Stripe
            $paymentIntent = PaymentIntent::retrieve($paymentIntentId);

            if ($paymentIntent->status !== 'succeeded') {
                $this->messages[] = 'El pago no fue exitoso';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            $course = AcademyCourse::find($courseId);

            if (!$course) {
                $this->messages[] = 'Curso no encontrado';
                $this->code = ResponseAlias::HTTP_NOT_FOUND;
                return $this->sendResponse();
            }

            // Verificar que el PaymentIntent corresponde al curso correcto
            if ($paymentIntent->metadata->course_id != $courseId || $paymentIntent->metadata->student_id != $student->id) {
                $this->messages[] = 'El pago no corresponde a este curso';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }

            // Verificar si el curso ya está asociado al estudiante
            $hasCourse = $student->courses()
                ->where('academy_courses.id', $courseId)
                ->where('academy_student_courses.payment_status', 'paid')
                ->exists();

            if ($hasCourse) {
                // Si el curso ya está comprado, verificar que el pago corresponda
                $pivot = DB::table('academy_student_courses')
                    ->where('student_id', $student->id)
                    ->where('course_id', $courseId)
                    ->where('payment_status', 'paid')
                    ->first();

                if ($pivot && $pivot->stripe_payment_intent_id === $paymentIntentId) {
                    // El curso ya está asociado con este mismo PaymentIntent, todo está bien
                    $this->response = [
                        'success' => true,
                        'payment_intent_id' => $paymentIntentId,
                        'course' => $course,
                        'already_processed' => true,
                    ];
                    $this->messages[] = 'Pago confirmado exitosamente';
                    $this->code = ResponseAlias::HTTP_OK;
                    return $this->sendResponse();
                } else {
                    // El curso está comprado pero con otro PaymentIntent (no debería pasar normalmente)
                    $this->messages[] = 'Este curso ya fue comprado anteriormente';
                    $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                    return $this->sendResponse();
                }
            }

            // Si no está asociado, verificar si existe el registro de pago
            $existingPayment = AcademyPayment::where('stripe_payment_intent_id', $paymentIntentId)->first();

            if (!$existingPayment) {
                // Crear registro de pago si no existe
                $payment = AcademyPayment::create([
                    'student_id' => $student->id,
                    'course_id' => $courseId,
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'amount' => $paymentIntent->amount / 100, // Convertir de centavos a euros
                    'currency' => strtoupper($paymentIntent->currency),
                    'status' => 'succeeded',
                    'paid_at' => now(),
                ]);
            } else {
                // Actualizar el estado del pago si existe
                $existingPayment->update([
                    'status' => 'succeeded',
                    'paid_at' => now(),
                ]);
            }

            // Asociar el curso al estudiante (idempotente - no importa si se llama varias veces)
            DB::table('academy_student_courses')
                ->updateOrInsert(
                    [
                        'student_id' => $student->id,
                        'course_id' => $courseId,
                    ],
                    [
                        'payment_status' => 'paid',
                        'stripe_payment_intent_id' => $paymentIntentId,
                        'purchased_at' => now(),
                        'updated_at' => now(),
                    ]
                );

            $this->response = [
                'success' => true,
                'payment_intent_id' => $paymentIntentId,
                'course' => $course,
            ];
            $this->messages[] = 'Pago confirmado exitosamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (ApiErrorException $e) {
            \Log::error('Error de Stripe al confirmar pago: ' . $e->getMessage());
            $this->messages[] = 'Error al verificar el pago: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        } catch (\Exception $e) {
            \Log::error('Error al confirmar pago: ' . $e->getMessage());
            $this->messages[] = 'Error al procesar el pago';
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Webhook de Stripe para recibir eventos de pago
     * Esta ruta debe ser pública y configurada en el panel de Stripe
     */
    public function webhook(Request $request)
    {
        // Configurar Stripe
        Stripe::setApiKey(config('services.stripe.secret'));

        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook_secret');

        $event = null;

        try {
            // Verificar la firma del webhook
            if ($webhookSecret) {
                $event = Webhook::constructEvent(
                    $payload,
                    $sigHeader,
                    $webhookSecret
                );
            } else {
                // Si no hay webhook secret configurado, registrar pero continuar (modo desarrollo)
                \Log::warning('STRIPE_WEBHOOK_SECRET no configurado. El webhook no está verificado.');
                $event = json_decode($payload, true);
            }
        } catch (\UnexpectedValueException $e) {
            // Payload inválido
            \Log::error('Error al parsear webhook de Stripe: ' . $e->getMessage());
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            // Firma inválida
            \Log::error('Error al verificar firma del webhook de Stripe: ' . $e->getMessage());
            return response()->json(['error' => 'Invalid signature'], 400);
        } catch (\Exception $e) {
            \Log::error('Error general en webhook de Stripe: ' . $e->getMessage());
            return response()->json(['error' => 'Webhook error'], 400);
        }

        // Manejar el evento
        try {
            switch ($event['type']) {
                case 'payment_intent.succeeded':
                    $this->handlePaymentIntentSucceeded($event['data']['object']);
                    break;

                case 'payment_intent.payment_failed':
                    $this->handlePaymentIntentFailed($event['data']['object']);
                    break;

                case 'payment_intent.canceled':
                    $this->handlePaymentIntentCanceled($event['data']['object']);
                    break;

                default:
                    \Log::info('Webhook de Stripe no manejado: ' . $event['type']);
            }

            return response()->json(['received' => true], 200);
        } catch (\Exception $e) {
            \Log::error('Error al procesar evento de Stripe: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Error processing event'], 500);
        }
    }

    /**
     * Manejar pago exitoso
     */
    private function handlePaymentIntentSucceeded($paymentIntent)
    {
        \Log::info('Webhook: payment_intent.succeeded - ID: ' . $paymentIntent['id']);

        try {
            $paymentIntentId = $paymentIntent['id'];
            $metadata = $paymentIntent['metadata'] ?? [];

            // Obtener información del pago desde metadata
            $studentId = $metadata['student_id'] ?? null;
            $courseId = $metadata['course_id'] ?? null;

            if (!$studentId || !$courseId) {
                \Log::warning('PaymentIntent sin metadata completa. ID: ' . $paymentIntentId);
                return;
            }

            $student = AcademyStudent::find($studentId);
            $course = AcademyCourse::find($courseId);

            if (!$student || !$course) {
                \Log::warning('Estudiante o curso no encontrado. Student ID: ' . $studentId . ', Course ID: ' . $courseId);
                return;
            }

            // Verificar si ya existe el pago
            $existingPayment = AcademyPayment::where('stripe_payment_intent_id', $paymentIntentId)->first();

            if (!$existingPayment) {
                // Crear registro de pago
                AcademyPayment::create([
                    'student_id' => $student->id,
                    'course_id' => $course->id,
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'amount' => $paymentIntent['amount'] / 100, // Convertir de centavos a euros
                    'currency' => strtoupper($paymentIntent['currency']),
                    'status' => 'succeeded',
                    'paid_at' => now(),
                ]);
            } else {
                // Actualizar estado si ya existe
                $existingPayment->update([
                    'status' => 'succeeded',
                    'paid_at' => now(),
                ]);
            }

            // Asociar el curso al estudiante
            DB::table('academy_student_courses')
                ->updateOrInsert(
                    [
                        'student_id' => $student->id,
                        'course_id' => $course->id,
                    ],
                    [
                        'payment_status' => 'paid',
                        'stripe_payment_intent_id' => $paymentIntentId,
                        'purchased_at' => now(),
                        'updated_at' => now(),
                    ]
                );

            \Log::info('Pago procesado exitosamente. Student ID: ' . $student->id . ', Course ID: ' . $course->id);
        } catch (\Exception $e) {
            \Log::error('Error al procesar pago exitoso: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Manejar pago fallido
     */
    private function handlePaymentIntentFailed($paymentIntent)
    {
        \Log::info('Webhook: payment_intent.payment_failed - ID: ' . $paymentIntent['id']);

        try {
            $paymentIntentId = $paymentIntent['id'];
            $metadata = $paymentIntent['metadata'] ?? [];

            $studentId = $metadata['student_id'] ?? null;
            $courseId = $metadata['course_id'] ?? null;

            if (!$studentId || !$courseId) {
                return;
            }

            // Buscar o crear registro de pago con estado failed
            $payment = AcademyPayment::where('stripe_payment_intent_id', $paymentIntentId)->first();

            if ($payment) {
                $payment->update([
                    'status' => 'failed',
                ]);
            } else {
                // Crear registro de pago fallido para mantener historial
                AcademyPayment::create([
                    'student_id' => $studentId,
                    'course_id' => $courseId,
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'amount' => $paymentIntent['amount'] / 100,
                    'currency' => strtoupper($paymentIntent['currency']),
                    'status' => 'failed',
                ]);
            }

            // NO asociar el curso al estudiante si el pago falló

            \Log::info('Pago fallido registrado. PaymentIntent ID: ' . $paymentIntentId);
        } catch (\Exception $e) {
            \Log::error('Error al procesar pago fallido: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Manejar pago cancelado
     */
    private function handlePaymentIntentCanceled($paymentIntent)
    {
        \Log::info('Webhook: payment_intent.canceled - ID: ' . $paymentIntent['id']);

        try {
            $paymentIntentId = $paymentIntent['id'];
            $metadata = $paymentIntent['metadata'] ?? [];

            $studentId = $metadata['student_id'] ?? null;
            $courseId = $metadata['course_id'] ?? null;

            if (!$studentId || !$courseId) {
                return;
            }

            // Actualizar estado del pago
            $payment = AcademyPayment::where('stripe_payment_intent_id', $paymentIntentId)->first();

            if ($payment) {
                $payment->update([
                    'status' => 'canceled',
                ]);
            } else {
                // Crear registro de pago cancelado
                AcademyPayment::create([
                    'student_id' => $studentId,
                    'course_id' => $courseId,
                    'stripe_payment_intent_id' => $paymentIntentId,
                    'amount' => $paymentIntent['amount'] / 100,
                    'currency' => strtoupper($paymentIntent['currency']),
                    'status' => 'canceled',
                ]);
            }

            \Log::info('Pago cancelado registrado. PaymentIntent ID: ' . $paymentIntentId);
        } catch (\Exception $e) {
            \Log::error('Error al procesar pago cancelado: ' . $e->getMessage());
            throw $e;
        }
    }
}

