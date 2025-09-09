<?php

use App\Http\Controllers\BaseTextController;
use App\Http\Controllers\TextPromptController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Authentication routes (public)
Route::prefix('v1/auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});

// Public routes (for now - add auth middleware as needed)
Route::prefix('v1')->group(function () {
    // BaseText routes
    Route::apiResource('base-texts', BaseTextController::class);
    
    // TextPrompt routes
    Route::apiResource('text-prompts', TextPromptController::class);
    Route::post('text-prompts/{textPrompt}/update-repetition', [TextPromptController::class, 'updateRepetition']);
    Route::get('text-prompts-due', [TextPromptController::class, 'getDuePrompts']);
    
    // Topic routes
    Route::apiResource('topics', TopicController::class);
    Route::get('topics-stats', [TopicController::class, 'getTopicsWithStats']);
});

// Protected routes (require authentication)
Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('logout-all', [AuthController::class, 'logoutAll']);
    });
    
    // Add other authenticated routes here as needed
});
