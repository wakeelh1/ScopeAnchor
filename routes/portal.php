<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Freelancer dashboard
Route::middleware(['auth', 'role:freelancer'])
    ->get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

// Admin area
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('admin.users.toggle');
    });

// Client portal: no login, the secure token in the URL is the key.
Route::middleware(['client.link', 'throttle:client-portal'])
    ->prefix('c/{token}')
    ->group(function () {
        Route::get('/', [ClientPortalController::class, 'show'])->name('client.scope');
        Route::post('/scope', [ClientPortalController::class, 'decideScope'])->name('client.scope.decide');
        Route::get('/change-requests/{changeRequest}', [ClientPortalController::class, 'showChangeRequest'])
            ->name('client.change-request');
        Route::post('/change-requests/{changeRequest}', [ClientPortalController::class, 'decideChangeRequest'])
            ->name('client.change-request.decide');
    });
