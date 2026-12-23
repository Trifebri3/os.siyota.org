<?php

use App\Http\Controllers\Roles\ProgramLeader\ProgramCommunicationController;
use App\Http\Controllers\Roles\Volunteer\VolunteerContributionController;
use App\Http\Controllers\Roles\Volunteer\VolunteerDashboardController;
use App\Http\Controllers\Roles\Volunteer\VolunteerExploreController;
use App\Http\Controllers\Roles\Volunteer\VolunteerWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:volunteer'])
    ->prefix('volunteer')
    ->name('roles.volunteer.')
    ->group(function () {
        Route::get('/dashboard', [VolunteerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/explore', [VolunteerExploreController::class, 'index'])->name('explore');
        Route::post('/explore/redeem', [VolunteerExploreController::class, 'redeem'])->name('explore.redeem');
        Route::post('/explore/projects/{project}/join', [VolunteerExploreController::class, 'requestJoin'])->name('explore.join');
        Route::get('/projects', [VolunteerWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [VolunteerWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [VolunteerWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/tasks', [VolunteerWorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/calendar', [VolunteerWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/attendance', [VolunteerWorkspaceController::class, 'attendance'])->name('attendance');
        Route::get('/logbooks', [VolunteerWorkspaceController::class, 'logbooks'])->name('logbooks');
        Route::get('/reports', [VolunteerWorkspaceController::class, 'reports'])->name('reports');
        Route::get('/evaluations', [VolunteerWorkspaceController::class, 'evaluations'])->name('evaluations');
        Route::get('/kpi', [VolunteerWorkspaceController::class, 'kpi'])->name('kpi');
        Route::get('/finance', [VolunteerWorkspaceController::class, 'finance'])->name('finance');
        Route::get('/contributions', [VolunteerContributionController::class, 'index'])->name('contributions');
        Route::post('/contributions/stories', [VolunteerContributionController::class, 'storeStory'])->name('contributions.stories.store');
        Route::get('/communication', [ProgramCommunicationController::class, 'index'])->name('communication');
        Route::get('/map', [VolunteerWorkspaceController::class, 'map'])->name('map');
        Route::get('/sops', [VolunteerWorkspaceController::class, 'sops'])->name('sops');
        Route::get('/complaints', [VolunteerWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/notifications', [VolunteerWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [VolunteerWorkspaceController::class, 'profile'])->name('profile');
    });
