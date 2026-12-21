<?php

use App\Http\Controllers\DeployController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/privacy', 'privacy')->name('privacy');

// Used only by the CI deploy; returns 404 unless DEPLOY_TOKEN is configured and matches.
Route::post('/_deploy/migrate', [DeployController::class, 'migrate']);
