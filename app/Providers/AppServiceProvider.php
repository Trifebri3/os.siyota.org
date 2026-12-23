<?php

namespace App\Providers;

use App\Domains\Auth\Models\Invitation;
use App\Domains\Auth\Policies\InvitationPolicy;
use App\Domains\Complaint\Models\Complaint;
use App\Domains\Complaint\Policies\ComplaintPolicy;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\Folder;
use App\Domains\Document\Policies\DocumentPolicy;
use App\Domains\Document\Policies\FolderPolicy;
use App\Domains\Governance\Models\ActivityLog;
use App\Domains\Governance\Policies\ActivityLogPolicy;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Policies\OrganizationPolicy;
use App\Domains\Program\Models\Program;
use App\Domains\Program\Policies\ProgramPolicy;
use App\Domains\Project\Models\Project;
use App\Domains\Project\Policies\ProjectPolicy;
use App\Domains\Task\Models\Task;
use App\Domains\Task\Policies\TaskPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Invitation::class, InvitationPolicy::class);
        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(ActivityLog::class, ActivityLogPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(Folder::class, FolderPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
        Gate::policy(Complaint::class, ComplaintPolicy::class);
    }
}
