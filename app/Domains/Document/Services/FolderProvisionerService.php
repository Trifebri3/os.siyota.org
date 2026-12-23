<?php

namespace App\Domains\Document\Services;

use App\Domains\Document\Enums\ConfidentialityLevel;
use App\Domains\Document\Models\Folder;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;

class FolderProvisionerService
{
    /**
     * Auto-provision the standard Social Project OS folder hierarchy for a Project.
     */
    public function provisionForProject(Project $project, User $actor): Folder
    {
        $rootFolder = Folder::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'name' => $project->name,
            'slug' => Str::slug($project->code.'-'.$project->name),
            'confidentiality_level' => ConfidentialityLevel::Internal,
            'is_system_folder' => true,
            'created_by' => $actor->id,
        ]);

        $standardSubfolders = [
            ['name' => 'Administration', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Planning', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Programs', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Finance', 'level' => ConfidentialityLevel::Restricted],
            ['name' => 'Meeting Minutes', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Final Reports', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Carbon Accounting', 'level' => ConfidentialityLevel::Internal],
        ];

        foreach ($standardSubfolders as $sub) {
            Folder::create([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'parent_id' => $rootFolder->id,
                'name' => $sub['name'],
                'slug' => Str::slug($sub['name']),
                'confidentiality_level' => $sub['level'],
                'is_system_folder' => true,
                'created_by' => $actor->id,
            ]);
        }

        return $rootFolder;
    }

    /**
     * Auto-provision the standard subfolder hierarchy for a Program inside Project/Programs.
     */
    public function provisionForProgram(Program $program, User $actor): Folder
    {
        $project = $program->project;

        $programsParent = Folder::query()
            ->where('project_id', $project->id)
            ->whereNull('program_id')
            ->where('slug', 'programs')
            ->first();

        $programRoot = Folder::create([
            'organization_id' => $project->organization_id,
            'project_id' => $project->id,
            'program_id' => $program->id,
            'parent_id' => $programsParent?->id,
            'name' => $program->name,
            'slug' => Str::slug($program->code.'-'.$program->name),
            'confidentiality_level' => ConfidentialityLevel::Internal,
            'is_system_folder' => true,
            'created_by' => $actor->id,
        ]);

        $standardSubfolders = [
            ['name' => 'TOR', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'RAB', 'level' => ConfidentialityLevel::Restricted],
            ['name' => 'Reports', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Documentation', 'level' => ConfidentialityLevel::Internal],
            ['name' => 'Evaluation', 'level' => ConfidentialityLevel::Restricted],
        ];

        foreach ($standardSubfolders as $sub) {
            Folder::create([
                'organization_id' => $project->organization_id,
                'project_id' => $project->id,
                'program_id' => $program->id,
                'parent_id' => $programRoot->id,
                'name' => $sub['name'],
                'slug' => Str::slug($sub['name']),
                'confidentiality_level' => $sub['level'],
                'is_system_folder' => true,
                'created_by' => $actor->id,
            ]);
        }

        return $programRoot;
    }
}
