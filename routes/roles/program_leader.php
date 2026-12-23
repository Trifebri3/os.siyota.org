<?php

use App\Http\Controllers\Roles\ProgramLeader\ProgramCommunicationController;
use App\Http\Controllers\Roles\ProgramLeader\ProgramLeaderDashboardController;
use App\Http\Controllers\Roles\ProgramLeader\ProgramLeaderWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:program_leader'])
    ->prefix('program-leader')
    ->name('roles.program_leader.')
    ->group(function () {
        Route::get('/dashboard', [ProgramLeaderDashboardController::class, 'index'])->name('dashboard');
        Route::get('/projects', [ProgramLeaderWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [ProgramLeaderWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [ProgramLeaderWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/tasks', [ProgramLeaderWorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/calendar', [ProgramLeaderWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/attendance', [ProgramLeaderWorkspaceController::class, 'attendance'])->name('attendance');
        Route::get('/logbooks', [ProgramLeaderWorkspaceController::class, 'logbooks'])->name('logbooks');
        Route::get('/reports', [ProgramLeaderWorkspaceController::class, 'reports'])->name('reports');
        Route::get('/kpi', [ProgramLeaderWorkspaceController::class, 'kpi'])->name('kpi');
        Route::get('/finance', [ProgramLeaderWorkspaceController::class, 'finance'])->name('finance');
        Route::get('/communication', [ProgramCommunicationController::class, 'index'])->name('communication');
        Route::post('/communication', [ProgramCommunicationController::class, 'store'])->name('communication.store');
        Route::get('/map', [ProgramLeaderWorkspaceController::class, 'map'])->name('map');
        Route::get('/sops', [ProgramLeaderWorkspaceController::class, 'sops'])->name('sops');
        Route::get('/complaints', [ProgramLeaderWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/notifications', [ProgramLeaderWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [ProgramLeaderWorkspaceController::class, 'profile'])->name('profile');
    });
