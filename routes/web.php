<?php

use Illuminate\Support\Facades\Route;
use App\Models\Service;
use App\Models\WorkTime;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/home', function () { return 'Payment successful!'; })->name('home');
Route::get('/success', function () { return 'Payment successful!'; })->name('success');
Route::get('/cancel', function () { return 'Payment canceled.'; })->name('cancel');

// Route::get('/test-duration', function () {
//     $service = Service::find(1);
//     if (!$service) {
//         return 'Service with ID 1 not found.';
//     }
//     return 'Duration: ' . ($service->duration_minutes ?? 'Not set');
// });

// Route::get('/test-duration', function () {
//     $service = Service::find(1);
//     if (!$service) {
//         return 'Service with ID 1 not found.';
//     }
//     return 'Duration: ' . ($service->duration_minutes ?? 'Not set');
// });

// Route::get('/test-worktime/{specialist_id}/{day}', function ($specialist_id, $day) {
//     $workTimes = WorkTime::where('specialist_id', $specialist_id)
//                         ->where('day_of_week', ucfirst(strtolower($day)))
//                         ->get();
//     return $workTimes;
// });
