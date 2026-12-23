<?php

use App\Http\Controllers\Roles\ProgramLeader\ProgramCommunicationController;
use App\Http\Controllers\Roles\ProjectOfficer\ProjectOfficerCommunicationCenterController;
use App\Http\Controllers\Roles\ProjectOfficer\ProjectOfficerControlCenterController;
use App\Http\Controllers\Roles\ProjectOfficer\ProjectOfficerDashboardController;
use App\Http\Controllers\Roles\ProjectOfficer\ProjectOfficerPublicPortalController;
use App\Http\Controllers\Roles\ProjectOfficer\ProjectOfficerWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:project_officer'])
    ->prefix('project-officer')
    ->name('roles.project_officer.')
    ->group(function () {
        Route::get('/dashboard', [ProjectOfficerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/control-center', [ProjectOfficerControlCenterController::class, 'index'])->name('control-center');
        Route::get('/public-portal', [ProjectOfficerPublicPortalController::class, 'index'])->name('public-portal');
        Route::post('/public-portal/programs/{program}/photos', [ProjectOfficerPublicPortalController::class, 'uploadProgramPhotos'])->name('public-portal.programs.photos');
        Route::delete('/public-portal/programs/{program}/gallery/{index}', [ProjectOfficerPublicPortalController::class, 'deleteGalleryPhoto'])->name('public-portal.programs.gallery.destroy');
        Route::get('/risks', [ProjectOfficerControlCenterController::class, 'risks'])->name('risks');
        Route::post('/risks', [ProjectOfficerControlCenterController::class, 'storeRisk'])->name('risks.store');
        Route::patch('/risks/{risk}/status', [ProjectOfficerControlCenterController::class, 'updateRiskStatus'])->name('risks.status');
        Route::get('/communication', [ProgramCommunicationController::class, 'index'])->name('communication');
        Route::post('/communication', [ProgramCommunicationController::class, 'store'])->name('communication.store');
        Route::get('/communication-center', [ProjectOfficerCommunicationCenterController::class, 'index'])->name('communication-center');
        Route::post('/communication-center/integrations/{channel}', [ProjectOfficerCommunicationCenterController::class, 'saveIntegration'])->name('communication-center.integrations.save');
        Route::post('/communication-center/broadcast', [ProjectOfficerCommunicationCenterController::class, 'storeBroadcast'])->name('communication-center.broadcast');
        Route::post('/communication-center/scheduled/{campaign}/cancel', [ProjectOfficerCommunicationCenterController::class, 'cancelScheduled'])->name('communication-center.scheduled.cancel');
        Route::post('/communication-center/templates', [ProjectOfficerCommunicationCenterController::class, 'storeTemplate'])->name('communication-center.templates.store');
        Route::patch('/communication-center/rules/{rule}', [ProjectOfficerCommunicationCenterController::class, 'updateRule'])->name('communication-center.rules.update');
        Route::post('/communication-center/logs/{log}/retry', [ProjectOfficerCommunicationCenterController::class, 'retryLog'])->name('communication-center.logs.retry');
        Route::get('/advisor-directions', [\App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorActionCenterController::class, 'index'])->name('advisor-directions');
        Route::get('/my-evaluations', [\App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorActionCenterController::class, 'evaluations'])->name('my-evaluations');
        Route::get('/projects', [ProjectOfficerWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [ProjectOfficerWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [ProjectOfficerWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/tasks', [ProjectOfficerWorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/calendar', [ProjectOfficerWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/attendance', [ProjectOfficerWorkspaceController::class, 'attendance'])->name('attendance');
        Route::get('/logbooks', [ProjectOfficerWorkspaceController::class, 'logbooks'])->name('logbooks');
        Route::get('/reports', [ProjectOfficerWorkspaceController::class, 'reports'])->name('reports');
        Route::get('/kpi', [ProjectOfficerWorkspaceController::class, 'kpi'])->name('kpi');
        Route::get('/finance', [ProjectOfficerWorkspaceController::class, 'finance'])->name('finance');
        Route::get('/carbon', [ProjectOfficerWorkspaceController::class, 'carbon'])->name('carbon');
        Route::get('/impact', [ProjectOfficerWorkspaceController::class, 'impact'])->name('impact');
        Route::get('/map', [ProjectOfficerWorkspaceController::class, 'map'])->name('map');
        Route::get('/final-reports', [ProjectOfficerWorkspaceController::class, 'finalReports'])->name('final-reports');
        Route::get('/sops', [ProjectOfficerWorkspaceController::class, 'sops'])->name('sops');
        Route::get('/complaints', [ProjectOfficerWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/invitations', [ProjectOfficerWorkspaceController::class, 'invitations'])->name('invitations');
        Route::get('/notifications', [ProjectOfficerWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [ProjectOfficerWorkspaceController::class, 'profile'])->name('profile');
    });
