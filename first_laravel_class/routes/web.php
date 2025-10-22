<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\EventCommentController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\AdvertisementController;

// Public routes
Route::get('/', [ContentController::class, 'index']);

// Event Comments
Route::get('/api/events/{eventId}/comments', [EventCommentController::class, 'index']);
Route::post('/api/events/comments', [EventCommentController::class, 'store']);

// Newsletter
Route::post('/api/newsletter/subscribe', [NewsletterController::class, 'subscribe']);
Route::post('/api/newsletter/unsubscribe', [NewsletterController::class, 'unsubscribe']);

// Ads
Route::get('/api/ads', [AdvertisementController::class, 'index']);
Route::post('/api/ads', [AdvertisementController::class, 'store']);
Route::post('/api/ads/{id}/click', [AdvertisementController::class, 'trackClick']);
Route::post('/api/ads/{id}/view', [AdvertisementController::class, 'trackView']);

// Admin routes (protected by simple API key header X-ADMIN-KEY)
Route::get('/admin/comments', [EventCommentController::class, 'listAll']);
Route::post('/admin/comments/{id}/approve', [EventCommentController::class, 'approve']);
Route::post('/admin/ads/{id}/toggle', [AdvertisementController::class, 'toggleActive']);
Route::post('/admin/ads/{id}', [AdvertisementController::class, 'update']);

// CORS preflight (development)
Route::options('/{any}', function () {
	return response('', 200)
		->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
		->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-ADMIN-KEY')
		->header('Access-Control-Allow-Origin', '*');
})->where('any', '.*');