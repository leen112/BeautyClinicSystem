<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SpecialistController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\NotificationController;



Route::post('/registerUser', [AuthController::class, 'registerUser']);
Route::post('/registerSpecialist', [AuthController::class, 'registerSpecialist']);
Route::post('/admin/login', [AuthController::class, 'login']);
Route::post('/user/login', [AuthController::class, 'login']);
Route::post('/specialist/login', [AuthController::class, 'login']);



/*
| User Routes
*/

Route::middleware(['auth:sanctum', 'role:user'])->prefix('user')->group(function () {

    Route::get('/logout', [AuthController::class, 'logout']);
    Route::get('/search', [SearchController::class, 'search']);
    Route::get('/offers', [UserController::class, 'getSpecialOffers']);
    Route::get('/services', [UserController::class, 'getAllServices']);
    Route::get('/specialists', [UserController::class, 'getAllSpecialists']);
    Route::get('/getServiceDetails/{id}', [UserController::class, 'getServiceDetails']);
    Route::get('/profile', [UserController::class, 'profile']);
    Route::post('/update-profile', [UserController::class, 'updateProfile']);
    Route::get('/getAvailableTimes', [UserController::class, 'getAvailableTimes']);
    Route::post('/reservations/book', [ReservationController::class, 'book']);
    Route::get('/reservations/current', [ReservationController::class, 'current']);
    Route::get('/reservations/archived', [ReservationController::class, 'archived']);
    Route::delete('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);
    Route::post('/review', [ReviewController::class, 'store']);
    Route::get('/serviceReview/{service_id}', [ReviewController::class, 'getServiceReviews']);

    // LanaZ
    Route::post('/wallet/deposit', [App\Http\Controllers\PaymentController::class, 'depositToWallet']);
});

// lanaZ ( public route for Stripe)
Route::get('/wallet/deposit/success', [App\Http\Controllers\PaymentController::class, 'handleDepositSuccess'])->name('wallet.deposit.success');


/*
| Specialist Routes
*/

Route::middleware(['auth:sanctum', 'role:specialist'])->prefix('specialist')->group(function () {

    Route::get('/profile', function () {
        return response()->json(['message' => 'Specialist profile']);
    });

    Route::post('/completeProfile', [SpecialistController::class, 'completeProfile']);
    Route::get('/logout', [AuthController::class, 'logout']);
    Route::get('/getSpecialistProfile', [SpecialistController::class, 'getSpecialistProfile']);
    Route::post('/updateServices', [SpecialistController::class, 'updateServices']);
    Route::get('/getMyReservations', [SpecialistController::class, 'getMyReservations']);
    Route::get('/reservations/archived', [SpecialistController::class, 'getArchivedReservations']);
    Route::post('/reservations/{id}/complete', [SpecialistController::class, 'markReservationAsCompleted']);
    Route::post('/setWorkDays', [SpecialistController::class, 'setWorkDays']);
    Route::get('/getWorkDays', [SpecialistController::class, 'getWorkDays']);
    Route::post('/reservations/{id}/reject', [SpecialistController::class, 'rejectReservation']);
    Route::post('/addMyService/{id}', [SpecialistController::class, 'addMyService']);
    Route::get('/getAllServices', [SpecialistController::class, 'getAllServices']);
    Route::get('/getMyServices', [SpecialistController::class, 'getMyServices']);

    // lanaZ
    Route::post('/reservations/{id}/request-cancellation', [SpecialistController::class, 'requestCancellation']);


});


/*
| Admin Routes
*/
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', function () {
        return response()->json(['message' => 'Admin dashboard']);
    });

    Route::post('/createSpecialist', [AdminController::class, 'createSpecialist']);
    Route::post('/addService', [AdminController::class, 'addService']);
    Route::post('/updateService/{id}', [AdminController::class, 'updateService']);
    Route::get('/getAllServices', [AdminController::class, 'getAllServices']);
    Route::delete('/deleteServices/{id}', [AdminController::class, 'deleteService']);
    Route::delete('/deleteSpecialist/{id}', [AdminController::class, 'deleteSpecialist']);
    Route::get('/getAllSpecialists', [AdminController::class, 'getAllSpecialists']);
    Route::patch('/services/{id}/toggle-offer', [AdminController::class, 'toggleOffer']);
    Route::get('/logout', [AuthController::class, 'logout']);


    // lanaZ
    Route::post('/reservations/{id}/approve-cancellation', [AdminController::class, 'approveCancellation']);
    Route::post('/reservations/{id}/reject-cancellation', [AdminController::class, 'rejectCancellation']);
    Route::post('/settings/points', [AdminController::class, 'updatePointSettings']);
    // Route::get('/reports/reservations/export', [AdminController::class, 'exportReservations']);

});


Route::middleware('auth:sanctum')->post('/payment/checkout', [PaymentController::class, 'createCheckoutSession']);
Route::post('/fcm-token', [UserController::class, 'updateFcmToken'])->middleware('auth:sanctum');
Route::post('/send-test-notification/{userId}', [NotificationController::class, 'sendTestNotification']);
