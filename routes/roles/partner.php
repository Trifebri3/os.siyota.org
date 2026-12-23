<?php

use App\Http\Controllers\Roles\Partner\PartnerDashboardController;
use App\Http\Controllers\Roles\Partner\PartnerWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:partner'])
    ->prefix('partner')
    ->name('roles.partner.')
    ->group(function () {
        Route::get('/dashboard', [PartnerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/projects', [PartnerWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [PartnerWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [PartnerWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/calendar', [PartnerWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/map', [PartnerWorkspaceController::class, 'map'])->name('map');
        Route::get('/complaints', [PartnerWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/notifications', [PartnerWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [PartnerWorkspaceController::class, 'profile'])->name('profile');
    });
