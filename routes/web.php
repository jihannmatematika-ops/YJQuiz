<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AttemptController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\TeacherController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);

        Route::get('/student/attempts', [AttemptController::class, 'myAttempts']);

        Route::prefix('teacher')->group(function () {
            Route::get('/students', [TeacherController::class, 'students']);
            Route::post('/students', [TeacherController::class, 'storeStudent']);
            Route::put('/students/{student}', [TeacherController::class, 'updateStudent']);
            Route::delete('/students/{student}', [TeacherController::class, 'destroyStudent']);
            Route::get('/students/{student}/questions', [TeacherController::class, 'studentQuestions']);
            Route::put('/students/{student}/questions', [TeacherController::class, 'syncStudentQuestions']);
            Route::get('/attempts', [TeacherController::class, 'studentAttempts']);
        });

        Route::prefix('admin')->group(function () {
            Route::get('/users', [AdminController::class, 'users']);
            Route::post('/users', [AdminController::class, 'storeUser']);
            Route::put('/users/{user}', [AdminController::class, 'updateUser']);
            Route::delete('/users/{user}', [AdminController::class, 'destroyUser']);
        });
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
