<?php

use App\Http\Controllers\LunchController;
use Illuminate\Support\Facades\Route;

// Redirect root to dashboard
Route::get('/', function () {
    return redirect('/dashboard');
});

// Lunch management
Route::post('/lunch/clear', [LunchController::class, 'clear'])
    ->name('lunch.clear')
    ->middleware(['auth']);

// Cheap change check for the day view, polled from the browser instead of a full Livewire round trip
Route::get('/day/last-seen', fn () => response()->json([
    'current' => app(\App\Services\LastSeenService::class)->current(),
]))
    ->name('day.last-seen')
    ->middleware(['auth']);
