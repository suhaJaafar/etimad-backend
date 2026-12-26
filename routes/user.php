<?php

use App\Http\Controllers\User\ApplicationController;
use App\Http\Controllers\User\ApplicationDocumentController;
use App\Http\Controllers\User\AuthController;
use App\Http\Controllers\User\DocumentTypeController;
use App\Http\Controllers\User\GovernorateController;
use App\Http\Controllers\User\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

    Route::middleware(['auth:user', 'account'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::put('password', [AuthController::class, 'changePassword']);
    });
});

Route::middleware(['auth:user', 'account'])->group(function () {
    Route::get('governorates', [GovernorateController::class, 'index']);
    Route::get('document-types', [DocumentTypeController::class, 'index']);

    // An account follows one application, so it has no id in the URL.
    Route::prefix('my/application')->group(function () {
        Route::get('/', [ApplicationController::class, 'show']);
        Route::post('/', [ApplicationController::class, 'store']);
        Route::put('/', [ApplicationController::class, 'update']);
        Route::delete('/', [ApplicationController::class, 'destroy']);
        Route::post('submit', [ApplicationController::class, 'submit']);
        Route::post('documents', [ApplicationDocumentController::class, 'store'])->middleware('throttle:30,1');
        Route::delete('documents/{documentId}/files/{fileId}', [ApplicationDocumentController::class, 'destroyFile']);
    });

    Route::prefix('my/notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('read-all', [NotificationController::class, 'readAll']);
        Route::post('{id}/read', [NotificationController::class, 'read'])->where('id', '[0-9a-f-]{36}');
    });
});
