<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\NewsletterController;

Route::get('/', [ContentController::class, 'index']);
Route::get('/events', [ContentController::class, 'events']);
Route::get('/ads', [ContentController::class, 'ads']);

// Newsletter routes
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe']);
Route::post('/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe']);
