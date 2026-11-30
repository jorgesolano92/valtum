<?php

namespace App\Http\Middleware;

use App\Models\Responses\ErrorHandlerResponse;
use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Tymon\JWTAuth\Contracts\Providers\Auth;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param \Illuminate\Http\Request $request
     * @param Closure $next
     * @param string ...$guards
     * @return array|string|null
     */
    public function handle($request, Closure $next, ...$guards)
    {
        // Si se especifica el guard academy_api, usar autenticación JWT
        if (in_array('academy_api', $guards) || (empty($guards) && ($request->is('academy/*') || $request->is('auth/academy/*')))) {
            try {
                $authHeader = $request->header('authorization');
                if (!empty(trim($authHeader))) {
                    // Remover "Bearer " si existe
                    $token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
                    if (!empty($token)) {
                        // Obtener payload y buscar directamente en AcademyStudent
                        $payload = \JWTAuth::setToken($token)->getPayload();
                        $userId = $payload->get('sub');
                        $student = \App\Models\AcademyStudent::find($userId);
                        if ($student) {
                            return $next($request);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Si falla, continuar con el flujo normal
                \Log::error('Error en middleware Authenticate para academy_api: ' . $e->getMessage());
            }
        }

        // Para otros guards, usar la lógica original
        try {
            if (!empty(trim($request->header('authorization')))) {
                $is_exists = \App\Models\User::where('id', auth()->user()->id)->exists();
                if ($is_exists) {
                    return $next($request);
                }
            }
        } catch (\Exception $e) {}

        return response()->json([
            'messages' => ['Unauthorized'],
            'code' => 401
        ], 401);
    }
}
