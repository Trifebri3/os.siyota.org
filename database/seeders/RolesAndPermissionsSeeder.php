<?php

namespace Database\Seeders;

use App\Domains\Auth\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Identity & Admin
            'invitations.manage',
            'roles.manage',
            'organization.manage',
            'agreements.manage',
            'audit_logs.view',
            // Projects & Programs
            'projects.view',
            'projects.create',
            'projects.update',
            'projects.archive',
            'programs.view',
            'programs.create',
            'programs.update',
            'programs.assign_leader',
            'programs.manage_members',
            // Operations
            'tasks.view',
            'tasks.create',
            'tasks.update',
            'tasks.review',
            'events.view',
            'events.create',
            'events.manage_minutes',
            'attendance.scan',
            'attendance.verify',
            'attendance.view_own',
            // Reporting & KPI
            'logbooks.submit',
            'logbooks.review',
            'reports.individual.submit',
            'reports.weekly.submit',
            'reports.weekly.approve',
            'reports.monthly.submit',
            'reports.monthly.approve',
            'evaluations.self.submit',
            'evaluations.leader.submit',
            'kpi.configure',
            'kpi.verify',
            'kpi.view_own',
            // Finance
            'budgets.manage',
            'expenses.request',
            'expenses.approve_po',
            'expenses.approve_board',
            'expenses.verify_realization',
            'finance.view_summary',
            // Documents & SOP
            'folders.manage',
            'documents.upload',
            'documents.approve',
            'documents.manage_permissions',
            'sops.manage',
            'sops.acknowledge',
            // Impact, Carbon & Geo
            'carbon.manage',
            'carbon.verify',
            'impact.manage',
            'impact.verify',
            'sites.manage',
            'field_visits.record',
            // Governance & Portal
            'complaints.submit',
            'complaints.handle',
            'portal.publish',
            'final_reports.generate',
            'final_reports.approve',
            'advisor.directions.manage',
            'advisor.evaluations.manage',
            'advisor.recommendations.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $rolePermissions = [
            RoleName::SuperAdmin->value => $permissions,

            RoleName::Board->value => [
                'audit_logs.view',
                'projects.view',
                'programs.view',
                'tasks.view',
                'events.view',
                'events.create',
                'events.manage_minutes',
                'reports.monthly.approve',
                'finance.view_summary',
                'expenses.approve_board',
                'carbon.verify',
                'impact.verify',
                'complaints.handle',
                'portal.publish',
                'final_reports.approve',
            ],

            RoleName::ProjectAdvisor->value => [
                'projects.view',
                'programs.view',
                'tasks.view',
                'events.view',
                'events.create',
                'events.manage_minutes',
                'reports.monthly.approve',
                'finance.view_summary',
                'kpi.verify',
                'carbon.verify',
                'impact.verify',
                'complaints.handle',
                'advisor.directions.manage',
                'advisor.evaluations.manage',
                'advisor.recommendations.manage',
            ],

            RoleName::ProjectOfficer->value => [
                'invitations.manage',
                'agreements.manage',
                'projects.view',
                'projects.create',
                'projects.update',
                'projects.archive',
                'programs.view',
                'programs.create',
                'programs.update',
                'programs.assign_leader',
                'programs.manage_members',
                'tasks.view',
                'tasks.create',
                'tasks.update',
                'tasks.review',
                'events.view',
                'events.create',
                'events.manage_minutes',
                'attendance.scan',
                'attendance.verify',
                'attendance.view_own',
                'logbooks.review',
                'reports.weekly.approve',
                'reports.monthly.submit',
                'kpi.configure',
                'kpi.verify',
                'budgets.manage',
                'expenses.approve_po',
                'expenses.verify_realization',
                'finance.view_summary',
                'folders.manage',
                'documents.upload',
                'documents.approve',
                'documents.manage_permissions',
                'sops.manage',
                'sops.acknowledge',
                'carbon.manage',
                'carbon.verify',
                'impact.manage',
                'impact.verify',
                'sites.manage',
                'field_visits.record',
                'complaints.submit',
                'complaints.handle',
                'portal.publish',
                'final_reports.generate',
                'final_reports.approve',
            ],

            RoleName::ProgramLeader->value => [
                'projects.view',
                'programs.view',
                'programs.update',
                'programs.manage_members',
                'tasks.view',
                'tasks.create',
                'tasks.update',
                'tasks.review',
                'events.view',
                'events.create',
                'events.manage_minutes',
                'attendance.scan',
                'attendance.verify',
                'attendance.view_own',
                'logbooks.review',
                'reports.weekly.submit',
                'evaluations.leader.submit',
                'kpi.view_own',
                'expenses.request',
                'documents.upload',
                'sops.acknowledge',
                'field_visits.record',
                'complaints.submit',
            ],

            RoleName::Volunteer->value => [
                'projects.view',
                'programs.view',
                'tasks.view',
                'tasks.update',
                'events.view',
                'attendance.view_own',
                'logbooks.submit',
                'reports.individual.submit',
                'evaluations.self.submit',
                'kpi.view_own',
                'expenses.request',
                'sops.acknowledge',
                'complaints.submit',
            ],

            RoleName::Partner->value => [
                'projects.view',
                'programs.view',
                'events.view',
                'complaints.submit',
            ],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($perms);
        }
    }
}
