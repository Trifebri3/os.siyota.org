<?php

use App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorActionCenterController;
use App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorDashboardController;
use App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:project_advisor'])
    ->prefix('project-advisor')
    ->name('roles.project_advisor.')
    ->group(function () {
        Route::get('/dashboard', [ProjectAdvisorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/action-center', [ProjectAdvisorActionCenterController::class, 'index'])->name('action-center');
        Route::post('/action-center', [ProjectAdvisorActionCenterController::class, 'storeInstruction'])->name('action-center.store');
        Route::patch('/action-center/{instruction}/review', [ProjectAdvisorActionCenterController::class, 'reviewInstruction'])->name('action-center.review');
        Route::get('/po-evaluations', [ProjectAdvisorActionCenterController::class, 'evaluations'])->name('po-evaluations');
        Route::post('/po-evaluations', [ProjectAdvisorActionCenterController::class, 'storeEvaluation'])->name('po-evaluations.store');
        Route::get('/projects', [ProjectAdvisorWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [ProjectAdvisorWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [ProjectAdvisorWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/tasks', [ProjectAdvisorWorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/calendar', [ProjectAdvisorWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/reports', [ProjectAdvisorWorkspaceController::class, 'reports'])->name('reports');
        Route::get('/kpi', [ProjectAdvisorWorkspaceController::class, 'kpi'])->name('kpi');
        Route::get('/finance', [ProjectAdvisorWorkspaceController::class, 'finance'])->name('finance');
        Route::get('/carbon', [ProjectAdvisorWorkspaceController::class, 'carbon'])->name('carbon');
        Route::get('/impact', [ProjectAdvisorWorkspaceController::class, 'impact'])->name('impact');
        Route::get('/map', [ProjectAdvisorWorkspaceController::class, 'map'])->name('map');
        Route::get('/final-reports', [ProjectAdvisorWorkspaceController::class, 'finalReports'])->name('final-reports');
        Route::get('/sops', [ProjectAdvisorWorkspaceController::class, 'sops'])->name('sops');
        Route::get('/complaints', [ProjectAdvisorWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/notifications', [ProjectAdvisorWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [ProjectAdvisorWorkspaceController::class, 'profile'])->name('profile');
    });
