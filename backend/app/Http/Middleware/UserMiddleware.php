<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use JWTAuth;
use Exception;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;

class UserMiddleware extends BaseMiddleware
{

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        try {
            // Obtener el token del header Authorization
            // El frontend envía solo el token sin "Bearer"
            $token = null;
            
            if ($request->hasHeader('Authorization')) {
                $authHeader = $request->header('Authorization');
                
                // Si viene con "Bearer", extraer solo el token
                if (preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                    $token = $matches[1];
                } else {
                    // Si no tiene "Bearer", el header completo es el token
                    $token = trim($authHeader);
                }
            }
            
            // Si hay token, autenticar
            if ($token) {
                $user = JWTAuth::setToken($token)->authenticate();
            } else {
                // Intentar parsear directamente (por si acaso)
                $user = JWTAuth::parseToken()->authenticate();
            }
            
            if ($user) {
                // Asegurar que el usuario esté disponible para auth()
                auth()->setUser($user);
                
                $userData = auth()->user();
                if ($userData && ($userData->role_id == Role::ID_USER||$userData->role_id == Role::ID_ADMIN_CONTEST||$userData->role_id == Role::ID_USER_COMMERCIAL||
                    $userData->role_id == Role::ID_ADMIN || $userData->role_id == Role::ID_ACREEDOR) && $userData->confirmed == 1) {
                    return $next($request);
                }
            }
        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return response()->json([
                'messages' => ['Token expired'],
                'code' => 401
            ], 401);
        } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
            return response()->json([
                'messages' => ['Token invalid'],
                'code' => 401
            ], 401);
        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            return response()->json([
                'messages' => ['Token error: ' . $e->getMessage()],
                'code' => 401
            ], 401);
        } catch (Exception $e) {
            // Log del error para debugging
            \Log::error('UserMiddleware Error: ' . $e->getMessage());
        }
        
        return response()->json([
            'messages' => ['Unauthorized'],
            'code' => 401
        ], 401);
    }
}
