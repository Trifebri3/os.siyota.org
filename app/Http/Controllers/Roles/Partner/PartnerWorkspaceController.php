<?php

namespace App\Http\Controllers\Roles\Partner;

use App\Http\Controllers\Calendar\CalendarController;
use App\Http\Controllers\Complaint\ComplaintController;
use App\Http\Controllers\Document\DocumentController;
use App\Http\Controllers\Geospatial\GeospatialController;
use App\Http\Controllers\Notification\NotificationController;
use App\Http\Controllers\Organization\ProfileController;
use App\Http\Controllers\Program\ProgramController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Roles\BaseRoleWorkspaceController;
use Illuminate\Http\Request;
use Inertia\Response;

class PartnerWorkspaceController extends BaseRoleWorkspaceController
{
    protected function roleFolder(): string
    {
        return 'partner';
    }

    public function projects(Request $r): Response { return $this->renderRoleView(app(ProjectController::class)->index($r), 'Projects'); }
    public function programs(Request $r): Response { return $this->renderRoleView(app(ProgramController::class)->index($r), 'Programs'); }
    public function documents(Request $r): Response { return $this->renderRoleView(app(DocumentController::class)->index($r), 'Documents'); }
    public function calendar(Request $r): Response { return $this->renderRoleView(app(CalendarController::class)->index($r), 'Calendar'); }
    public function map(Request $r): Response { return $this->renderRoleView(app(GeospatialController::class)->index($r), 'Map'); }
    public function complaints(Request $r): Response { return $this->renderRoleView(app(ComplaintController::class)->index($r), 'Complaints'); }
    public function notifications(Request $r): Response { return $this->renderRoleView(app(NotificationController::class)->index($r), 'Notifications'); }
    public function profile(Request $r): Response { return $this->renderRoleView(app(ProfileController::class)->show($r), 'Profile'); }
}
