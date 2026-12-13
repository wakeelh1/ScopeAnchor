<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\ClientLinkController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ScopeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home'])->name('home');

// Pages for visitors who are not logged in.
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Freelancer area: projects, scope, client links and change requests.
Route::middleware(['auth', 'role:freelancer'])->group(function () {
    Route::resource('projects', ProjectController::class);
    Route::patch('projects/{project}/status', [ProjectController::class, 'updateStatus'])
        ->name('projects.status.update');

    // Scope editor
    Route::get('projects/{project}/scope', [ScopeController::class, 'edit'])
        ->name('projects.scope.edit');
    Route::post('projects/{project}/scope/items', [ScopeController::class, 'storeItem'])
        ->name('projects.scope.items.store');
    Route::put('projects/{project}/scope/items/{item}', [ScopeController::class, 'updateItem'])
        ->name('projects.scope.items.update');
    Route::delete('projects/{project}/scope/items/{item}', [ScopeController::class, 'destroyItem'])
        ->name('projects.scope.items.destroy');
    Route::post('projects/{project}/scope/submit', [ScopeController::class, 'submit'])
        ->name('projects.scope.submit');

    // Secure client link
    Route::post('projects/{project}/client-link', [ClientLinkController::class, 'store'])
        ->name('projects.client-link.store');
    Route::post('projects/{project}/client-link/email', [ClientLinkController::class, 'email'])
        ->middleware('throttle:6,1')
        ->name('projects.client-link.email');
    Route::delete('projects/{project}/client-link', [ClientLinkController::class, 'revoke'])
        ->name('projects.client-link.revoke');

    // Change requests ("create" must come before "{changeRequest}")
    Route::get('projects/{project}/change-requests/create', [ChangeRequestController::class, 'create'])
        ->name('projects.change-requests.create');
    Route::post('projects/{project}/change-requests', [ChangeRequestController::class, 'store'])
        ->name('projects.change-requests.store');
    Route::get('projects/{project}/change-requests/{changeRequest}', [ChangeRequestController::class, 'show'])
        ->name('projects.change-requests.show');
    Route::post('projects/{project}/change-requests/{changeRequest}/decide', [ChangeRequestController::class, 'decide'])
        ->name('projects.change-requests.decide');
    Route::post('projects/{project}/change-requests/{changeRequest}/recheck', [ChangeRequestController::class, 'recheck'])
        ->name('projects.change-requests.recheck');
});

// Dashboard, admin and client portal routes.
require __DIR__.'/portal.php';
