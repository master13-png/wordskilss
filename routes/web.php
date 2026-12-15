<?php

use App\Http\Controllers\OrganizerController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');
Route::controller(OrganizerController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::post('/login', 'login')->middleware('throttle:15,1');
    Route::post('/logout', 'logout');
    Route::get('/events', 'index');
    Route::match(['get', 'post'], '/events/create', 'form');
    Route::get('/events/{event}', 'detail')->whereNumber('event');
    Route::get('/events/{event}/report', 'report')->whereNumber('event');
    Route::match(['get', 'post'], '/events/{event}/edit', 'form')->whereNumber('event');
    Route::match(['get', 'post'], '/events/{event}/{kind}/{item}', 'form')->whereNumber('event')->whereIn('kind', ['session', 'channel', 'room', 'ticket'])->where('item','create|[0-9]+');
});
