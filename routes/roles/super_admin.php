<?php

use App\Http\Controllers\Roles\SuperAdmin\SuperAdminDashboardController;
use App\Http\Controllers\Roles\SuperAdmin\SuperAdminWorkspaceController;
use App\Http\Controllers\Roles\SuperAdmin\SuperAdminYotaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding.completed', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('roles.super_admin.')
    ->group(function () {
        Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/yota-management', [SuperAdminYotaController::class, 'index'])->name('yota-management');
        Route::patch('/yota-management/projects/{project}/redeem', [SuperAdminYotaController::class, 'updateProjectRedeem'])->name('yota-management.projects.redeem');
        Route::post('/yota-management/requests/{joinRequest}/review', [SuperAdminYotaController::class, 'reviewJoinRequest'])->name('yota-management.requests.review');
        Route::patch('/yota-management/users/{user}/membership-type', [SuperAdminYotaController::class, 'updateUserMembershipType'])->name('yota-management.users.type');
        Route::patch('/yota-management/users/{user}/role', [SuperAdminYotaController::class, 'updateUserRole'])->name('yota-management.users.role');
        Route::get('/projects', [SuperAdminWorkspaceController::class, 'projects'])->name('projects');
        Route::get('/programs', [SuperAdminWorkspaceController::class, 'programs'])->name('programs');
        Route::get('/documents', [SuperAdminWorkspaceController::class, 'documents'])->name('documents');
        Route::get('/tasks', [SuperAdminWorkspaceController::class, 'tasks'])->name('tasks');
        Route::get('/calendar', [SuperAdminWorkspaceController::class, 'calendar'])->name('calendar');
        Route::get('/attendance', [SuperAdminWorkspaceController::class, 'attendance'])->name('attendance');
        Route::get('/logbooks', [SuperAdminWorkspaceController::class, 'logbooks'])->name('logbooks');
        Route::get('/reports', [SuperAdminWorkspaceController::class, 'reports'])->name('reports');
        Route::get('/kpi', [SuperAdminWorkspaceController::class, 'kpi'])->name('kpi');
        Route::get('/finance', [SuperAdminWorkspaceController::class, 'finance'])->name('finance');
        Route::get('/carbon', [SuperAdminWorkspaceController::class, 'carbon'])->name('carbon');
        Route::get('/impact', [SuperAdminWorkspaceController::class, 'impact'])->name('impact');
        Route::get('/map', [SuperAdminWorkspaceController::class, 'map'])->name('map');
        Route::get('/final-reports', [SuperAdminWorkspaceController::class, 'finalReports'])->name('final-reports');
        Route::get('/sops', [SuperAdminWorkspaceController::class, 'sops'])->name('sops');
        Route::get('/complaints', [SuperAdminWorkspaceController::class, 'complaints'])->name('complaints');
        Route::get('/invitations', [SuperAdminWorkspaceController::class, 'invitations'])->name('invitations');
        Route::get('/organization', [SuperAdminWorkspaceController::class, 'organization'])->name('organization');
        Route::get('/audit-logs', [SuperAdminWorkspaceController::class, 'auditLogs'])->name('audit-logs');
        Route::get('/notifications', [SuperAdminWorkspaceController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [SuperAdminWorkspaceController::class, 'profile'])->name('profile');
    });
