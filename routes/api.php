<?php

use App\Http\Controllers\AttendeeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->controller(AttendeeController::class)->group(function () {
    Route::get('events', 'events');
    Route::post('login', 'login')->middleware('throttle:15,1');
    Route::post('logout', 'logout');
    Route::get('registrations', 'registrations');
    $path = 'organizers/{organizer}/events/{event}';
    Route::get($path, 'detail');
    Route::post("$path/registration", 'register');
    Route::post("$path/rating", 'rate');
    Route::post("$path/sessions/{session}/rating", 'rate')->whereNumber('session');
});
