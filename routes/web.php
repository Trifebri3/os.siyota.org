<?php

use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Attendance\MemberQrVerifyController;
use App\Http\Controllers\Auth\AccessPendingController;
use App\Http\Controllers\Auth\GoogleOAuthController;
use App\Http\Controllers\Auth\ImpersonationController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\KeycloakOidcController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\Carbon\CarbonController;
use App\Http\Controllers\Complaint\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Document\DocumentController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Geospatial\GeospatialController;
use App\Http\Controllers\Governance\AuditLogController;
use App\Http\Controllers\Governance\FinalReportController;
use App\Http\Controllers\Impact\ImpactController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Organization\OnboardingController;
use App\Http\Controllers\Organization\OrganizationSettingsController;
use App\Http\Controllers\Organization\ProfileController;
use App\Http\Controllers\Performance\KpiController;
use App\Http\Controllers\Performance\SelfEvaluationController;
use App\Http\Controllers\Program\ProgramController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\PublicPortal\PublicPortalController;
use App\Http\Controllers\Reporting\LogbookController;
use App\Http\Controllers\Reporting\ProgressReportController;
use App\Http\Controllers\Sop\SopController;
use App\Http\Controllers\Task\TaskController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('public.portal'))
    ->name('home');

// Isolated Role Route Modules (Backend <-> Frontend Strict Role Isolation)
require __DIR__.'/roles/public.php';
require __DIR__.'/roles/super_admin.php';
require __DIR__.'/roles/board.php';
require __DIR__.'/roles/project_advisor.php';
require __DIR__.'/roles/project_officer.php';
require __DIR__.'/roles/program_leader.php';
require __DIR__.'/roles/volunteer.php';
require __DIR__.'/roles/partner.php';

// Dual-Behavior Member QR Verification (Public Biodata & Verified Badge; Admin/PO/Leader -> Quick Check-In)
Route::get('/member/verify/{qrToken}', [MemberQrVerifyController::class, 'show'])
    ->name('member.qr.verify');

// OIDC Back-Channel Logout (called server-to-server by Keycloak id.siyota.or.id)
Route::post('/auth/backchannel-logout', [KeycloakOidcController::class, 'backchannelLogout'])
    ->name('auth.yota.backchannel-logout');

// Guest / Invitation-Only Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');

    Route::get('/invite/{token}', [InvitationController::class, 'showAccept'])->name('invitations.accept');
    Route::get('/register/yota-member', [\App\Http\Controllers\Auth\YotaMemberRegistrationController::class, 'show'])->name('yota.register');
    Route::post('/register/yota-member', [\App\Http\Controllers\Auth\YotaMemberRegistrationController::class, 'store'])->middleware('throttle:10,1')->name('yota.register.store');
    Route::get('/auth/google/redirect', [GoogleOAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleOAuthController::class, 'callback'])->name('auth.google.callback');
    Route::get('/auth/yota/redirect', [KeycloakOidcController::class, 'redirect'])->name('auth.yota.redirect');
    Route::get('/auth/yota/callback', [KeycloakOidcController::class, 'callback'])->name('auth.yota.callback');
});

// Authenticated Routes (including Blocked/Pending Access & Onboarding)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('impersonate.start');
    Route::post('/impersonate-leave', [ImpersonationController::class, 'leave'])->name('impersonate.leave');

    Route::get('/access-pending', [AccessPendingController::class, 'show'])->name('access.pending');
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    // Fully Onboarded & Agreement-Verified Workspace
    Route::middleware('onboarding.completed')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::match(['patch', 'post'], '/profile', [ProfileController::class, 'update'])->name('profile.update');

        // Ruang Pribadi & Pusat Panduan
        Route::get('/guide', fn () => \Inertia\Inertia::render('Guide/Index'))->name('guide.index');
        Route::get('/personal', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'index'])->name('personal.index');
        Route::post('/personal/todos', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'store'])->name('personal.todos.store');
        Route::patch('/personal/todos/{todo}/toggle', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'toggle'])->name('personal.todos.toggle');
        Route::delete('/personal/todos/{todo}', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'destroy'])->name('personal.todos.destroy');
        Route::post('/personal/notes', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'storeNote'])->name('personal.notes.store');
        Route::delete('/personal/notes/{note}', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'destroyNote'])->name('personal.notes.destroy');
        Route::post('/personal/goals', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'storeGoal'])->name('personal.goals.store');
        Route::patch('/personal/goals/{goal}/progress', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'incrementGoal'])->name('personal.goals.progress');
        Route::delete('/personal/goals/{goal}', [\App\Http\Controllers\Personal\PersonalTodoController::class, 'destroyGoal'])->name('personal.goals.destroy');

        // Personal AI & LinkedIn Presence (Strictly per-user isolated)
        Route::get('/ai-workspace', [\App\Http\Controllers\Ai\PersonalAiController::class, 'index'])->name('ai.workspace');
        Route::post('/ai-workspace/settings', [\App\Http\Controllers\Ai\PersonalAiController::class, 'saveAiSettings'])->name('ai.settings.save');
        Route::post('/ai-workspace/analyze', [\App\Http\Controllers\Ai\PersonalAiController::class, 'analyze'])->name('ai.analyze');
        Route::post('/ai-workspace/quick-command', [\App\Http\Controllers\Ai\PersonalAiController::class, 'quickCommand'])->name('ai.quick_command');
        Route::post('/ai-workspace/proposals/{proposal}/approve', [\App\Http\Controllers\Ai\PersonalAiController::class, 'approveProposal'])->name('ai.proposals.approve');
        Route::post('/ai-workspace/proposals/{proposal}/reject', [\App\Http\Controllers\Ai\PersonalAiController::class, 'rejectProposal'])->name('ai.proposals.reject');
        Route::get('/ai-workspace/linkedin/connect', [\App\Http\Controllers\Ai\PersonalAiController::class, 'connectLinkedin'])->name('ai.linkedin.connect');
        Route::get('/ai-workspace/linkedin/callback', [\App\Http\Controllers\Ai\PersonalAiController::class, 'linkedinCallback'])->name('ai.linkedin.callback');
        Route::post('/ai-workspace/linkedin/disconnect', [\App\Http\Controllers\Ai\PersonalAiController::class, 'disconnectLinkedin'])->name('ai.linkedin.disconnect');
        Route::post('/ai-workspace/linkedin/preferences', [\App\Http\Controllers\Ai\PersonalAiController::class, 'saveLinkedinPreferences'])->name('ai.linkedin.preferences');
        Route::patch('/ai-workspace/drafts/{draft}', [\App\Http\Controllers\Ai\PersonalAiController::class, 'updateDraft'])->name('ai.drafts.update');
        Route::post('/ai-workspace/drafts/{draft}/publish', [\App\Http\Controllers\Ai\PersonalAiController::class, 'publishDraft'])->name('ai.drafts.publish');

        // Phase 2: Projects
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::post('/projects/{project}/phases', [ProjectController::class, 'storePhase'])->name('projects.phases.store');
        Route::post('/projects/{project}/members', [ProjectController::class, 'addMember'])->name('projects.members.store');

        // Phase 2: Programs
        Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
        Route::post('/projects/{project}/programs', [ProgramController::class, 'store'])->name('programs.store');
        Route::get('/programs/{program}', [ProgramController::class, 'show'])->name('programs.show');
        Route::patch('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        Route::post('/programs/{program}/members', [ProgramController::class, 'addMember'])->name('programs.members.store');
        Route::delete('/programs/{program}/members/{member}', [ProgramController::class, 'removeMember'])->name('programs.members.destroy');

        // Phase 2: Multi-Folder Document Repository
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents/folders', [DocumentController::class, 'storeFolder'])->name('documents.folders.store');
        Route::post('/documents/folders/{folder}/upload', [DocumentController::class, 'uploadDocument'])->name('documents.upload');
        Route::post('/documents/folders/{folder}/permissions', [DocumentController::class, 'grantFolderPermission'])->name('documents.folders.permissions');
        Route::post('/documents/{document}/versions', [DocumentController::class, 'uploadVersion'])->name('documents.versions.store');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

        // Phase 3: Tasks
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('/advisor-instructions/{instruction}/respond', [\App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorActionCenterController::class, 'poRespondInstruction'])->name('advisor.instructions.respond');
        Route::post('/po-evaluations/{evaluation}/respond', [\App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorActionCenterController::class, 'poRespondEvaluation'])->name('advisor.evaluations.respond');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
        Route::post('/tasks/{task}/notes', [TaskController::class, 'storeNote'])->name('tasks.notes.store');
        Route::post('/tasks/{task}/form-submit', [TaskController::class, 'submitForm'])->name('tasks.form.submit');
        Route::post('/tasks/{task}/generate-next', [TaskController::class, 'generateNextOccurrence'])->name('tasks.generate_next');
        Route::delete('/tasks/{task}/attachments/{attachment}', [TaskController::class, 'destroyAttachment'])->name('tasks.attachments.destroy');

        // Phase 3: Calendar & Meeting Minutes
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
        Route::post('/calendar/events', [CalendarController::class, 'store'])->name('calendar.events.store');
        Route::post('/calendar/events/{event}/minutes', [CalendarController::class, 'storeMinutes'])->name('calendar.events.minutes');

        // Phase 3: QR Attendance with Selfie & GPS
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/events/{event}/sessions', [AttendanceController::class, 'openSession'])->name('attendance.sessions.open');
        Route::post('/attendance/sessions/{session}/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
        Route::post('/attendance/{attendance}/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.checkout');

        // Phase 3: SOP Center
        Route::get('/sops', [SopController::class, 'index'])->name('sops.index');
        Route::post('/sops', [SopController::class, 'store'])->name('sops.store');
        Route::post('/sops/versions/{version}/acknowledge', [SopController::class, 'acknowledge'])->name('sops.acknowledge');

        // Phase 3: Confidential Complaints & Feedback
        Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
        Route::patch('/complaints/{complaint}/resolve', [ComplaintController::class, 'resolve'])->name('complaints.resolve');

        // Phase 4: Logbooks & Progress Reports
        Route::get('/logbooks', [LogbookController::class, 'index'])->name('logbooks.index');
        Route::post('/logbooks', [LogbookController::class, 'store'])->name('logbooks.store');
        Route::post('/logbooks/{logbook}/review', [LogbookController::class, 'review'])->name('logbooks.review');

        Route::get('/reports', [ProgressReportController::class, 'index'])->name('reports.index');
        Route::post('/reports', [ProgressReportController::class, 'store'])->name('reports.store');
        Route::post('/reports/{report}/review', [ProgressReportController::class, 'review'])->name('reports.review');

        // Phase 4: Self-Evaluation & KPI Engine
        Route::get('/evaluations/self', [SelfEvaluationController::class, 'index'])->name('evaluations.self.index');
        Route::post('/evaluations/self', [SelfEvaluationController::class, 'store'])->name('evaluations.self.store');

        Route::get('/kpi', [KpiController::class, 'index'])->name('kpi.index');
        Route::post('/kpi/indicators', [KpiController::class, 'storeIndicator'])->name('kpi.indicators.store');
        Route::post('/kpi/indicators/{indicator}/measurements', [KpiController::class, 'recordMeasurement'])->name('kpi.measurements.store');
        Route::post('/kpi/performance-reviews', [KpiController::class, 'storePerformanceReview'])->name('kpi.reviews.store');

        // Phase 5: Financial Management (RAB, Expense Requests, PO/Board Approvals, Realization)
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance/budgets', [FinanceController::class, 'storeBudget'])->name('finance.budgets.store');
        Route::post('/finance/expenses', [FinanceController::class, 'storeExpenseRequest'])->name('finance.expenses.store');
        Route::post('/finance/expenses/{expenseRequest}/approve-po', [FinanceController::class, 'approvePo'])->name('finance.expenses.approve-po');
        Route::post('/finance/expenses/{expenseRequest}/approve-board', [FinanceController::class, 'approveBoard'])->name('finance.expenses.approve-board');
        Route::post('/finance/expenses/{expenseRequest}/realize', [FinanceController::class, 'verifyRealization'])->name('finance.expenses.realize');

        // Phase 6: Mandatory Carbon Accounting, Impact (ROI/SROI) & Geospatial Monitoring
        Route::get('/carbon', [CarbonController::class, 'index'])->name('carbon.index');
        Route::post('/carbon/activities', [CarbonController::class, 'storeActivity'])->name('carbon.activities.store');
        Route::post('/carbon/activities/{activity}/verify', [CarbonController::class, 'verify'])->name('carbon.activities.verify');

        Route::get('/impact', [ImpactController::class, 'index'])->name('impact.index');
        Route::post('/impact/valuations', [ImpactController::class, 'storeValuation'])->name('impact.valuations.store');
        Route::post('/impact/valuations/{valuation}/verify', [ImpactController::class, 'verify'])->name('impact.valuations.verify');

        Route::get('/map', [GeospatialController::class, 'index'])->name('map.index');
        Route::post('/map/sites', [GeospatialController::class, 'storeSite'])->name('map.sites.store');

        // Phase 7: Public Publishing, Live Sync to SIYOTA.OR.ID, 17-Section Final Report Generator & Notifications
        Route::post('/projects/{project}/publish', [PublicPortalController::class, 'publishProject'])->name('projects.publish');
        Route::post('/projects/{project}/sync-web', [PublicPortalController::class, 'syncProjectToWeb'])->name('projects.sync-web');
        Route::post('/projects/{project}/publish-article', [PublicPortalController::class, 'publishArticleToWeb'])->name('projects.publish-article');

        Route::get('/final-reports', [FinalReportController::class, 'index'])->name('final-reports.index');
        Route::post('/final-reports/generate', [FinalReportController::class, 'generate'])->name('final-reports.generate');
        Route::post('/final-reports/{finalReport}/approve', [FinalReportController::class, 'approve'])->name('final-reports.approve');
        Route::get('/final-reports/{finalReport}/export-csv', [FinalReportController::class, 'exportCsv'])->name('final-reports.export-csv');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');

        // Invitations & Pending Google Member Approval (Super Admin & Project Officer)
        Route::get('/admin/invitations', [InvitationController::class, 'index'])->name('admin.invitations.index');
        Route::post('/admin/invitations', [InvitationController::class, 'store'])->name('admin.invitations.store');
        Route::post('/admin/invitations/{invitation}/resend', [InvitationController::class, 'resend'])->name('admin.invitations.resend');
        Route::post('/admin/invitations/{invitation}/revoke', [InvitationController::class, 'revoke'])->name('admin.invitations.revoke');
        Route::post('/admin/pending-members/{user}/approve', [AccessPendingController::class, 'approve'])->name('admin.pending-members.approve');

        // Organization & Membership Agreements
        Route::get('/admin/organization', [OrganizationSettingsController::class, 'edit'])->name('admin.organization.edit');
        Route::patch('/admin/organization', [OrganizationSettingsController::class, 'update'])->name('admin.organization.update');
        Route::post('/admin/organization/agreements', [OrganizationSettingsController::class, 'publishAgreement'])->name('admin.organization.agreements.store');

        // Governance Audit Logs
        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    });
});
