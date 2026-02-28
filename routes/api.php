<?php

use App\Presentation\Http\Controllers\Api\EventController;
use App\Presentation\Http\Controllers\Api\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('events')->group(function () {
    Route::get('/', [EventController::class, 'index']);
    Route::post('/', [EventController::class, 'store']);
    Route::get('/{id}', [EventController::class, 'show']);

    Route::post('/{eventId}/registrations', [RegistrationController::class, 'store']);
    Route::delete('/{eventId}/registrations/{registrationId}', [RegistrationController::class, 'destroy']);
});
