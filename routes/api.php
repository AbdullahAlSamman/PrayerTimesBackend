<?php

use App\Http\Controllers\PrayerController;
use Illuminate\Support\Facades\Route;

// Public, read-only endpoints consumed by the Android app. Paths and response
// shapes are a contract with already-installed clients: do not change them.
Route::get('/prayers', [PrayerController::class, 'index']);
Route::get('/prayer/{date}', [PrayerController::class, 'show']);
Route::get('/prayer/nested/{date}', [PrayerController::class, 'getPrayer']);
