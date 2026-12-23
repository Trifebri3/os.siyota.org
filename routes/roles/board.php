<?php

use App\Http\Controllers\Roles\Board\BoardDashboardController;
use App\Http\Controllers\Roles\Board\BoardGovernanceController;
use App\Http\Controllers\Roles\Board\BoardWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:board'])
    ->prefix('board')
    ->name('roles.board.')
    ->group(function () {
        Route::get('/dashboard', [BoardDashboardController::class, 'index'])->name('dashboard');
        Route::get('/control-center', [BoardGovernanceController::class, 'controlCenter'])->name('control-center');
        Route::get('/decisions', [BoardGovernanceController::class, 'decisions'])->name('decisions');
        Route::post('/decisions', [BoardGovernanceController::class, 'storeDecision'])->name('decisions.store');
        Route::patch('/decisions/{decision}/status', [BoardGovernanceController::class, 'updateDecisionStatus'])->name('decisions.status');
        Route::post('/mandates', [BoardGovernanceController::class, 'storeMandate'])->name('mandates.store');
        Route::patch('/mandates/{mandate}/status', [BoardGovernanceController::class, 'updateMandateStatus'])->name('mandates.status');
        Route::get('/advisor-evaluations', [BoardGovernanceController::class, 'advisorEvaluations'])->name('advisor-evaluations');
        Route::post('/advisor-evaluations', [BoardGovernanceController::class, 'storeAdvisorEvaluation'])->name('advisor-evaluations.store');
        Route::get('/projects', [BoardWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [BoardWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [BoardWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/calendar', [BoardWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/reports', [BoardWorkspaceController::class, 'reports'])->name('reports');
        Route::get('/finance', [BoardWorkspaceController::class, 'finance'])->name('finance');
        Route::get('/carbon', [BoardWorkspaceController::class, 'carbon'])->name('carbon');
        Route::get('/impact', [BoardWorkspaceController::class, 'impact'])->name('impact');
        Route::get('/map', [BoardWorkspaceController::class, 'map'])->name('map');
        Route::get('/final-reports', [BoardWorkspaceController::class, 'finalReports'])->name('final-reports');
        Route::get('/sops', [BoardWorkspaceController::class, 'sops'])->name('sops');
        Route::get('/complaints', [BoardWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/audit-logs', [BoardWorkspaceController::class, 'auditLogs'])->name('audit-logs');
        Route::get('/notifications', [BoardWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [BoardWorkspaceController::class, 'profile'])->name('profile');
    });
