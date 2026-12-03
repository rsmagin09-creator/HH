<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;

// Attendee API (префикс /api задаётся Laravel автоматически)
Route::prefix('v1')->group(function () {
    Route::get('events', [EventController::class, 'index']);                                              // B1a
    Route::get('organizers/{organizer}/events/{event}', [EventController::class, 'show']);                 // B2a

    Route::post('login', [AuthController::class, 'login']);                                               // B3a
    Route::post('logout', [AuthController::class, 'logout']);                                             // B3b

    Route::post('organizers/{organizer}/events/{event}/registration', [RegistrationController::class, 'store']); // B4a
    Route::get('registrations', [RegistrationController::class, 'index']);                                // B4b
});
