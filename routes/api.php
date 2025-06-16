<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SpecialistController;
use App\Http\Controllers\AdminController;


// تسجيل مستخدم جديد (User فقط)
Route::post('/registerUser', [AuthController::class, 'registerUser']);
Route::post('/registerSpecialist', [AuthController::class, 'registerSpecialist']);
Route::post('/admin/login', [AuthController::class, 'login']);
Route::post('/user/login', [AuthController::class, 'login']);
Route::post('/specialist/login', [AuthController::class, 'login']);



/*
| User Routes (Requires Auth)
*/

Route::middleware(['auth:sanctum', 'role:user'])->prefix('user')->group(function () {

    Route::get('/logout', [AuthController::class, 'logout']);
});


/*
| Specialist Routes (Requires Auth)
*/

Route::middleware(['auth:sanctum', 'role:specialist'])->prefix('specialist')->group(function () {
    // عرض البروفايل كمثال
    Route::get('/profile', function () {
        return response()->json(['message' => 'Specialist profile']);
    });

    Route::post('/completeProfile', [SpecialistController::class, 'completeProfile']);
    Route::get('/logout', [AuthController::class, 'logout']);
    Route::get('/getSpecialistProfile', [SpecialistController::class, 'getSpecialistProfile']);
});


/*
| Admin Routes (Requires Auth)
*/
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        return response()->json(['message' => 'Admin dashboard']);
    });

    Route::post('/createSpecialist', [AdminController::class, 'createSpecialist']);

    Route::get('/logout', [AuthController::class, 'logout']);
});
