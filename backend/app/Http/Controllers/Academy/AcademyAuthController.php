<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\ApiController;
use App\Models\AcademyStudent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class AcademyAuthController extends ApiController
{
    /**
     * Verificar si el usuario de Oportunalia está logueado y obtener su información
     */
    public function checkOportunaliaUser(Request $request)
    {
        try {
            // Intentar obtener el token de Oportunalia desde el header
            $authHeader = $request->header('authorization');
            $oportunaliaToken = null;
            
            if ($authHeader) {
                $oportunaliaToken = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            }

            $user = null;
            if ($oportunaliaToken) {
                try {
                    // Intentar autenticar con el token de Oportunalia
                    $user = JWTAuth::setToken($oportunaliaToken)->authenticate();
                    // Verificar que sea un User de Oportunalia, no un AcademyStudent
                    if ($user instanceof AcademyStudent) {
                        $user = null;
                    }
                } catch (\Exception $e) {
                    // Token inválido o expirado
                    $user = null;
                }
            }

            if ($user && $user instanceof User) {
                // Verificar si ya existe en la academia
                $existingStudent = AcademyStudent::where('email', $user->email)->first();
                
                if ($existingStudent) {
                    // Ya existe, generar token de academia
                    $token = JWTAuth::fromUser($existingStudent);
                    $this->response = [
                        'user' => [
                            'id' => $user->id,
                            'email' => $user->email,
                            'firstname' => $user->firstname,
                            'lastname' => $user->lastname,
                        ],
                        'student' => $existingStudent,
                        'token' => $token,
                        'token_type' => 'bearer',
                        'already_registered' => true,
                    ];
                } else {
                    // No existe, devolver datos para registro
                    $this->response = [
                        'user' => [
                            'id' => $user->id,
                            'email' => $user->email,
                            'firstname' => $user->firstname,
                            'lastname' => $user->lastname,
                        ],
                        'already_registered' => false,
                    ];
                }
                $this->code = ResponseAlias::HTTP_OK;
            } else {
                // No hay usuario logueado en Oportunalia
                $this->response = [
                    'user' => null,
                    'already_registered' => false,
                ];
                $this->code = ResponseAlias::HTTP_OK;
            }
        } catch (\Exception $e) {
            $this->messages[] = 'Error al verificar usuario: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Auto-registro automático desde Oportunalia
     * Registra al usuario de Oportunalia en la academia sin pedir datos adicionales
     */
    public function autoRegister(Request $request)
    {
        try {
            // Obtener el token de Oportunalia desde el header
            $authHeader = $request->header('authorization');
            
            if (!$authHeader) {
                $this->messages[] = 'No autorizado. Debes estar logueado en ' . brand_name() . '.';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            $oportunaliaToken = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
            
            if (empty($oportunaliaToken)) {
                $this->messages[] = 'Token inválido';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Autenticar con el token de Oportunalia
            try {
                $user = JWTAuth::setToken($oportunaliaToken)->authenticate();
                
                // Verificar que sea un User de Oportunalia, no un AcademyStudent
                if ($user instanceof AcademyStudent) {
                    $this->messages[] = 'Ya estás registrado en la academia';
                    $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                    return $this->sendResponse();
                }
                
                if (!($user instanceof User)) {
                    $this->messages[] = 'Usuario no válido';
                    $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                    return $this->sendResponse();
                }
            } catch (\Exception $e) {
                $this->messages[] = 'Token inválido o expirado. Por favor, inicia sesión en ' . brand_name() . '.';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Verificar si ya existe en la academia
            $existingStudent = AcademyStudent::where('email', $user->email)->first();
            
            if ($existingStudent) {
                // Ya existe, generar token y devolver
                $token = JWTAuth::fromUser($existingStudent);
                $this->response = [
                    'student' => $existingStudent,
                    'token' => $token,
                    'token_type' => 'bearer',
                    'already_registered' => true,
                ];
                $this->code = ResponseAlias::HTTP_OK;
                return $this->sendResponse();
            }

            // No existe, crear automáticamente con los datos de Oportunalia
            $student = AcademyStudent::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'firstname' => $user->firstname,
                'lastname' => $user->lastname,
                'password' => Hash::make('academy_' . $user->id . '_' . time()), // Contraseña aleatoria segura
                'academy_registered_at' => now(),
            ]);

            // Generar token JWT
            $token = JWTAuth::fromUser($student);

            $this->response = [
                'student' => $student,
                'token' => $token,
                'token_type' => 'bearer',
                'already_registered' => false,
            ];
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al registrar estudiante: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Registro de estudiante de academia
     * Sincroniza automáticamente con usuario de Oportunalia si está logueado
     * Si hay usuario de Oportunalia, NO permite cambiar el email
     */
    public function register(Request $request)
    {
        // Primero verificar si hay un usuario de Oportunalia logueado
        $oportunaliaUser = null;
        $authHeader = $request->header('authorization');
        
        if ($authHeader) {
            try {
                $oportunaliaToken = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
                $user = JWTAuth::setToken($oportunaliaToken)->authenticate();
                if ($user instanceof User && !($user instanceof AcademyStudent)) {
                    $oportunaliaUser = $user;
                }
            } catch (\Exception $e) {
                // Token inválido, continuar con registro normal
            }
        }

        // Si hay usuario de Oportunalia, usar su email obligatoriamente y no permitir cambiarlo
        if ($oportunaliaUser) {
            // Forzar el email del usuario de Oportunalia
            $request->merge(['email' => $oportunaliaUser->email]);
            
            // Verificar si ya existe en academia
            $existingStudent = AcademyStudent::where('email', $oportunaliaUser->email)->first();
            if ($existingStudent) {
                // Ya existe, devolver token
                $token = JWTAuth::fromUser($existingStudent);
                $this->response = [
                    'student' => $existingStudent,
                    'token' => $token,
                    'token_type' => 'bearer',
                ];
                $this->code = ResponseAlias::HTTP_OK;
                return $this->sendResponse();
            }
            
            // Validar que el email enviado coincida con el de Oportunalia
            if ($request->has('email') && $request->get('email') !== $oportunaliaUser->email) {
                $this->messages[] = 'El email debe coincidir con el de tu cuenta de ' . brand_name() . ' (' . $oportunaliaUser->email . ')';
                $this->code = ResponseAlias::HTTP_BAD_REQUEST;
                return $this->sendResponse();
            }
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:academy_students,email',
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'password' => $oportunaliaUser ? 'nullable|string|min:6' : 'required|string|min:6',
        ]);
        
        // Si hay usuario de Oportunalia, forzar validación adicional
        if ($oportunaliaUser) {
            $validator->after(function ($validator) use ($oportunaliaUser, $request) {
                if ($request->has('email') && $request->get('email') !== $oportunaliaUser->email) {
                    $validator->errors()->add('email', 'El email debe coincidir con el de tu cuenta de ' . brand_name());
                }
            });
        }

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            $studentData = [
                'email' => $request->email,
                'firstname' => $oportunaliaUser ? $oportunaliaUser->firstname : $request->firstname,
                'lastname' => $oportunaliaUser ? $oportunaliaUser->lastname : $request->lastname,
                'password' => $request->password ?: 'temporary_password_' . time(), // Contraseña temporal si viene de Oportunalia
                'academy_registered_at' => now(),
            ];

            if ($oportunaliaUser) {
                $studentData['user_id'] = $oportunaliaUser->id;
            }

            $student = AcademyStudent::create($studentData);

            // Generar token JWT
            $token = JWTAuth::fromUser($student);

            $this->response = [
                'student' => $student,
                'token' => $token,
                'token_type' => 'bearer',
            ];
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al registrar estudiante: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Login de estudiante de academia
     * Si el usuario está logueado en Oportunalia, verifica que el email coincida
     */
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        $validator = Validator::make($credentials, [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->messages = $validator->errors()->all();
            $this->code = ResponseAlias::HTTP_BAD_REQUEST;
            return $this->sendResponse();
        }

        try {
            // Verificar si hay un usuario de Oportunalia logueado
            $oportunaliaUser = null;
            $authHeader = $request->header('authorization');
            
            if ($authHeader) {
                try {
                    $oportunaliaToken = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
                    $user = JWTAuth::setToken($oportunaliaToken)->authenticate();
                    if ($user instanceof User && !($user instanceof AcademyStudent)) {
                        $oportunaliaUser = $user;
                    }
                } catch (\Exception $e) {
                    // Token inválido, continuar con login normal
                }
            }

            // Si hay usuario de Oportunalia logueado, verificar que el email coincida
            if ($oportunaliaUser && $oportunaliaUser->email !== $credentials['email']) {
                $this->messages[] = 'El email debe coincidir con el de tu cuenta de ' . brand_name() . ' (' . $oportunaliaUser->email . ')';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Buscar estudiante por email
            $student = AcademyStudent::where('email', $credentials['email'])->first();

            if (!$student) {
                // Si no existe pero hay usuario de Oportunalia, crear automáticamente
                if ($oportunaliaUser) {
                    $student = AcademyStudent::create([
                        'user_id' => $oportunaliaUser->id,
                        'email' => $oportunaliaUser->email,
                        'firstname' => $oportunaliaUser->firstname,
                        'lastname' => $oportunaliaUser->lastname,
                        'password' => $credentials['password'],
                        'academy_registered_at' => now(),
                    ]);
                } else {
                    $this->messages[] = 'Credenciales inválidas';
                    $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                    return $this->sendResponse();
                }
            } else {
                // Verificar contraseña solo si no viene de Oportunalia o si tiene contraseña válida
                if (!$oportunaliaUser && !\Hash::check($credentials['password'], $student->password)) {
                    $this->messages[] = 'Credenciales inválidas';
                    $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                    return $this->sendResponse();
                }
            }

            // Generar token JWT
            $token = JWTAuth::fromUser($student);

            $this->response = [
                'student' => $student,
                'token' => 'Bearer ' . $token,
                'token_type' => 'bearer',
            ];
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al iniciar sesión: ' . $e->getMessage();
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }

    /**
     * Obtener perfil del estudiante autenticado
     */
    public function profile()
    {
        try {
            $student = JWTAuth::parseToken()->authenticate();

            if (!$student instanceof AcademyStudent) {
                $this->messages[] = 'Usuario no autorizado';
                $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
                return $this->sendResponse();
            }

            // Cargar cursos con información adicional
            $student->load(['courses' => function($query) {
                $query->with('tags');
            }]);

            $this->response = $student;
            $this->code = ResponseAlias::HTTP_OK;
        } catch (\Exception $e) {
            $this->messages[] = 'Error al obtener perfil';
            $this->code = ResponseAlias::HTTP_UNAUTHORIZED;
        }

        return $this->sendResponse();
    }

    /**
     * Logout
     */
    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            $this->messages[] = 'Sesión cerrada correctamente';
            $this->code = ResponseAlias::HTTP_OK;
        } catch (JWTException $e) {
            $this->messages[] = 'Error al cerrar sesión';
            $this->code = ResponseAlias::HTTP_INTERNAL_SERVER_ERROR;
        }

        return $this->sendResponse();
    }
}

