<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\ApplicationDocumentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DecisionController;
use App\Http\Controllers\Admin\DocumentTypeController;
use App\Http\Controllers\Admin\GovernorateController;
use App\Http\Controllers\Admin\InspectionController;
use App\Http\Controllers\Admin\PermissionsController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');

    Route::middleware(['auth:admin', 'account'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('password', [AuthController::class, 'changePassword']);
    });
});

// Each controller declares the permission every action needs in its constructor.
Route::middleware(['auth:admin', 'account'])->group(function () {
    Route::get('me/permissions', [PermissionsController::class, 'mine']);
    Route::get('permissions', [PermissionsController::class, 'index']);
    Route::get('governorates', [GovernorateController::class, 'index']);
    Route::get('dashboard', [DashboardController::class, 'index']);
    Route::get('inspections', [InspectionController::class, 'index']);
    Route::get('inspectors', [InspectionController::class, 'inspectors']);

    Route::prefix('roles')->group(function () {
        Route::get('/', [RoleController::class, 'index']);
        Route::post('/', [RoleController::class, 'store']);
        Route::get('{id}', [RoleController::class, 'show']);
        Route::put('{id}', [RoleController::class, 'update']);
        Route::delete('{id}', [RoleController::class, 'destroy']);
    });

    Route::prefix('admins')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::post('/', [AdminController::class, 'store']);
        Route::get('{id}', [AdminController::class, 'show']);
        Route::put('{id}', [AdminController::class, 'update']);
        Route::delete('{id}', [AdminController::class, 'destroy']);
        Route::post('{id}/activate', [AdminController::class, 'activate']);
        Route::post('{id}/deactivate', [AdminController::class, 'deactivate']);
        Route::post('{id}/end-sessions', [AdminController::class, 'endSessions']);
        Route::put('{id}/password', [AdminController::class, 'setPassword']);
    });

    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('{id}', [UserController::class, 'show']);
        Route::put('{id}', [UserController::class, 'update']);
        Route::delete('{id}', [UserController::class, 'destroy']);
        Route::post('{id}/activate', [UserController::class, 'activate']);
        Route::post('{id}/deactivate', [UserController::class, 'deactivate']);
        Route::post('{id}/end-sessions', [UserController::class, 'endSessions']);
        Route::put('{id}/password', [UserController::class, 'setPassword']);
    });

    Route::prefix('document-types')->group(function () {
        Route::get('/', [DocumentTypeController::class, 'index']);
        Route::post('/', [DocumentTypeController::class, 'store']);
        Route::get('{id}', [DocumentTypeController::class, 'show']);
        Route::put('{id}', [DocumentTypeController::class, 'update']);
        Route::delete('{id}', [DocumentTypeController::class, 'destroy']);
    });

    Route::prefix('applications')->group(function () {
        Route::get('/', [ApplicationController::class, 'index']);
        Route::post('/', [ApplicationController::class, 'store']);
        Route::get('{id}', [ApplicationController::class, 'show']);
        Route::put('{id}', [ApplicationController::class, 'update']);
        Route::delete('{id}', [ApplicationController::class, 'destroy']);
        Route::post('{id}/documents', [ApplicationDocumentController::class, 'store']);
        Route::delete('{id}/documents/{documentId}/files/{fileId}', [ApplicationDocumentController::class, 'destroyFile']);
        Route::post('{id}/documents/{documentId}/verify', [ApplicationDocumentController::class, 'verify']);
        Route::post('{id}/documents/{documentId}/reject', [ApplicationDocumentController::class, 'reject']);
        Route::post('{id}/documents/{documentId}/analyze', [ApplicationDocumentController::class, 'analyze']);
        Route::post('{id}/inspection', [InspectionController::class, 'store']);
        Route::put('{id}/inspection', [InspectionController::class, 'update']);
        Route::post('{id}/inspection/photos', [InspectionController::class, 'storePhotos']);
        Route::delete('{id}/inspection/photos/{photoId}', [InspectionController::class, 'destroyPhoto']);
        Route::post('{id}/inspection/report', [InspectionController::class, 'report']);
        Route::post('{id}/send-for-decision', [DecisionController::class, 'send']);
        Route::post('{id}/decision', [DecisionController::class, 'decide']);
    });
});
