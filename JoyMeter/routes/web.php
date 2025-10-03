<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SatisfactionController;

Route::get('/',        [SatisfactionController::class, 'index'])->name('home');
Route::post('/feedback',[SatisfactionController::class, 'store'])->name('feedback.store');
Route::get('/stats',   [SatisfactionController::class, 'stats'])->name('feedback.stats');
