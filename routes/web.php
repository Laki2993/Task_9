<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ModerationController;

Route::get('/moderator', [ModerationController::class, 'index']);
Route::post('/api/moderate', [ModerationController::class, 'moderate']);
Route::get('/api/history', [ModerationController::class, 'history']);
Route::get('/', function () {
    return view('welcome');
});
