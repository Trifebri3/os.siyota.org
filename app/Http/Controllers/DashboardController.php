<?php

namespace App\Http\Controllers;

use App\Domains\Auth\Enums\RoleName;
use App\Http\Controllers\Roles\Board\BoardDashboardController;
use App\Http\Controllers\Roles\Partner\PartnerDashboardController;
use App\Http\Controllers\Roles\ProgramLeader\ProgramLeaderDashboardController;
use App\Http\Controllers\Roles\ProjectAdvisor\ProjectAdvisorDashboardController;
use App\Http\Controllers\Roles\ProjectOfficer\ProjectOfficerDashboardController;
use App\Http\Controllers\Roles\SuperAdmin\SuperAdminDashboardController;
use App\Http\Controllers\Roles\Volunteer\VolunteerDashboardController;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $role = $request->user()?->primaryRoleName();

        return match ($role) {
            RoleName::SuperAdmin->value => app(SuperAdminDashboardController::class)->index(),
            RoleName::Board->value => app(BoardDashboardController::class)->index(),
            RoleName::ProjectAdvisor->value => app(ProjectAdvisorDashboardController::class)->index($request),
            RoleName::ProjectOfficer->value => app(ProjectOfficerDashboardController::class)->index($request),
            RoleName::ProgramLeader->value => app(ProgramLeaderDashboardController::class)->index($request),
            RoleName::Partner->value => app(PartnerDashboardController::class)->index($request),
            default => app(VolunteerDashboardController::class)->index($request),
        };
    }
}
