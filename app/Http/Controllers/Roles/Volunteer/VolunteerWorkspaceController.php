<?php

namespace App\Http\Controllers\Roles\Volunteer;

use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\Complaint\ComplaintController;
use App\Http\Controllers\Document\DocumentController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Geospatial\GeospatialController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Organization\ProfileController;
use App\Http\Controllers\Performance\KpiController;
use App\Http\Controllers\Performance\SelfEvaluationController;
use App\Http\Controllers\Program\ProgramController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Reporting\LogbookController;
use App\Http\Controllers\Reporting\ProgressReportController;
use App\Http\Controllers\Roles\BaseRoleWorkspaceController;
use App\Http\Controllers\Sop\SopController;
use App\Http\Controllers\Task\TaskController;
use Illuminate\Http\Request;
use Inertia\Response;

class VolunteerWorkspaceController extends BaseRoleWorkspaceController
{
    protected function roleFolder(): string
    {
        return 'volunteer';
    }

    public function projects(Request $r): Response { return $this->renderRoleView(app(ProjectController::class)->index($r), 'Projects'); }
    public function programs(Request $r): Response { return $this->renderRoleView(app(ProgramController::class)->index($r), 'Programs'); }
    public function documents(Request $r): Response { return $this->renderRoleView(app(DocumentController::class)->index($r), 'Documents'); }
    public function tasks(Request $r): Response { return $this->renderRoleView(app(TaskController::class)->index($r), 'Tasks'); }
    public function calendar(Request $r): Response { return $this->renderRoleView(app(CalendarController::class)->index($r), 'Calendar'); }
    public function attendance(Request $r): Response { return $this->renderRoleView(app(AttendanceController::class)->index($r), 'Attendance'); }
    public function logbooks(Request $r): Response { return $this->renderRoleView(app(LogbookController::class)->index($r), 'Logbooks'); }
    public function reports(Request $r): Response { return $this->renderRoleView(app(ProgressReportController::class)->index($r), 'Reports'); }
    public function evaluations(Request $r): Response { return $this->renderRoleView(app(SelfEvaluationController::class)->index($r), 'Evaluations'); }
    public function kpi(Request $r): Response { return $this->renderRoleView(app(KpiController::class)->index($r), 'Kpi'); }
    public function finance(Request $r): Response { return $this->renderRoleView(app(FinanceController::class)->index($r), 'Finance'); }
    public function map(Request $r): Response { return $this->renderRoleView(app(GeospatialController::class)->index($r), 'Map'); }
    public function sops(Request $r): Response { return $this->renderRoleView(app(SopController::class)->index($r), 'Sops'); }
    public function complaints(Request $r): Response { return $this->renderRoleView(app(ComplaintController::class)->index($r), 'Complaints'); }
    public function notifications(Request $r): Response { return $this->renderRoleView(app(NotificationController::class)->index($r), 'Notifications'); }
    public function profile(Request $r): Response { return $this->renderRoleView(app(ProfileController::class)->show($r), 'Profile'); }
}
