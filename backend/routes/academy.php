<?php

/*
|--------------------------------------------------------------------------
| Academy Module Routes
|--------------------------------------------------------------------------
|
| Rutas del módulo de Academia.
| Para desactivar el módulo, comenta la inclusión de este archivo en api.php
|
*/

use Illuminate\Support\Facades\Route;

// ============================================
// ACADEMY MODULE - ADMIN ROUTES
// ============================================
Route::group([
    'middleware' => 'adminRequired',
    'prefix' => 'admin/academy',
], function () {
    // Students
    Route::get('/students', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'listAll']);
    Route::post('/students', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'create']);
    Route::get('/students/{id}', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'detail']);
    Route::post('/students/{id}', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'edit']);
    Route::delete('/students/{id}', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'delete']);
    Route::get('/students/{id}/courses', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'studentCourses']);
    Route::get('/students/{id}/views', [\App\Http\Controllers\Admin\AcademyStudentController::class, 'studentViews']);

    // Courses
    Route::get('/courses', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'listAll']);
    Route::post('/courses', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'create']);
    Route::get('/courses/{id}', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'detail']);
    Route::post('/courses/{id}', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'edit']);
    Route::delete('/courses/{id}', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'delete']);
    Route::get('/courses/{id}/views', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'courseViews']);
    
    // Course Materials
    Route::post('/courses/{id}/materials', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'uploadMaterial']);
    Route::post('/courses/{courseId}/materials/{materialId}', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'updateMaterial']);
    Route::delete('/courses/{courseId}/materials/{materialId}', [\App\Http\Controllers\Admin\AcademyCourseController::class, 'deleteMaterial']);

    // Payments
    Route::get('/payments', [\App\Http\Controllers\Admin\AcademyPaymentController::class, 'listAll']);
    Route::get('/payments/{id}', [\App\Http\Controllers\Admin\AcademyPaymentController::class, 'detail']);
});

// ============================================
// ACADEMY MODULE - PUBLIC ROUTES
// ============================================
Route::group(['prefix' => 'academy'], function () {
    Route::get('/courses', [\App\Http\Controllers\Academy\AcademyController::class, 'listCourses']);
    Route::get('/course/{id}', [\App\Http\Controllers\Academy\AcademyController::class, 'courseDetail']);
    Route::get('/tags', [\App\Http\Controllers\Academy\AcademyController::class, 'listTags']);
    
    // Webhook de Stripe (debe ser pública y sin autenticación)
    Route::post('/webhook/stripe', [\App\Http\Controllers\Academy\AcademyPaymentController::class, 'webhook'])
        ->middleware('throttle:60,1'); // Limitar a 60 requests por minuto
});

// ============================================
// ACADEMY MODULE - AUTHENTICATED ROUTES
// ============================================
Route::group([
    'middleware' => 'auth:academy_api',
    'prefix' => 'academy',
], function () {
    Route::get('/my-courses', [\App\Http\Controllers\Academy\AcademyCourseController::class, 'myCourses']);
    Route::get('/oportunidades', [\App\Http\Controllers\Academy\AcademyController::class, 'listOpportunities']);
    Route::post('/course/{id}/view', [\App\Http\Controllers\Academy\AcademyCourseController::class, 'recordView']);
    Route::get('/course/{id}/progress', [\App\Http\Controllers\Academy\AcademyCourseController::class, 'getProgress']);
    Route::post('/course/{id}/add-to-my-courses', [\App\Http\Controllers\Academy\AcademyCourseController::class, 'addToMyCourses']);
    Route::post('/course/{id}/rating', [\App\Http\Controllers\Academy\AcademyController::class, 'submitRating']);
    
    // Payments
    Route::post('/course/{courseId}/simulate-payment', [\App\Http\Controllers\Academy\AcademyPaymentController::class, 'simulatePayment']); // Solo para testing
    Route::post('/course/{courseId}/create-payment-intent', [\App\Http\Controllers\Academy\AcademyPaymentController::class, 'createPaymentIntent']);
    Route::post('/course/{courseId}/confirm-payment', [\App\Http\Controllers\Academy\AcademyPaymentController::class, 'confirmPayment']);
});

// ============================================
// ACADEMY MODULE - AUTH ROUTES
// ============================================
Route::group([
    'middleware' => 'api',
    'prefix' => 'auth/academy',
], function () {
    Route::get('/check-oportunalia-user', [\App\Http\Controllers\Academy\AcademyAuthController::class, 'checkOportunaliaUser']);
    Route::post('/auto-register', [\App\Http\Controllers\Academy\AcademyAuthController::class, 'autoRegister']);
    Route::post('/register', [\App\Http\Controllers\Academy\AcademyAuthController::class, 'register']);
    Route::post('/login', [\App\Http\Controllers\Academy\AcademyAuthController::class, 'login']);
    Route::post('/logout', [\App\Http\Controllers\Academy\AcademyAuthController::class, 'logout']);
    Route::get('/profile', [\App\Http\Controllers\Academy\AcademyAuthController::class, 'profile'])->middleware('auth:academy_api');
});

