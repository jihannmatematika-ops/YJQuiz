<?php

use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuizController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::get('/quiz/active', [QuizController::class, 'active']);
    Route::put('/quizzes/{quiz}', [QuizController::class, 'update'])->middleware('auth');

    Route::get('/questions', [QuestionController::class, 'index']);
    Route::post('/questions', [QuestionController::class, 'store'])->middleware('auth');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->middleware('auth');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->middleware('auth');

    Route::get('/attempts', [AttemptController::class, 'index']);
    Route::post('/attempts', [AttemptController::class, 'store']);
    Route::get('/attempts/{attempt}', [AttemptController::class, 'show']);
    Route::delete('/attempts/{attempt}', [AttemptController::class, 'destroy'])->middleware('auth');
});

Route::get('/{any?}', function () {
    return view('app');
})->where('any', '.*');
