<?php

namespace Tests\Feature\Operations;

use App\Domains\Attendance\Models\Attendance;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Calendar\Models\Event;
use App\Domains\Complaint\Models\Complaint;
use App\Domains\Organization\Models\Organization;
use App\Domains\Sop\Models\Sop;
use App\Domains\Task\Models\Task;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            OrganizationSeeder::class,
        ]);
    }

    public function test_task_creation_assignment_and_volunteer_status_update(): void
    {
        $po = $this->createActiveUser('po.task@example.org', RoleName::ProjectOfficer);
        $vol = $this->createActiveUser('vol.task@example.org', RoleName::Volunteer);
        $otherVol = $this->createActiveUser('other.vol@example.org', RoleName::Volunteer);

        $this->actingAs($po)->post(route('tasks.store'), [
            'scope' => 'individual',
            'title' => 'Distribute Hygiene Kits',
            'priority' => 'high',
            'assignee_ids' => [$vol->id],
        ])->assertRedirect();

        $task = Task::where('title', 'Distribute Hygiene Kits')->firstOrFail();

        // Assigned volunteer can update status
        $this->actingAs($vol)->patch(route('tasks.status', $task), [
            'status' => 'in_progress',
            'comment' => 'Started distribution at site A',
        ])->assertRedirect();

        $this->assertSame('in_progress', $task->fresh()->status->value);

        // Unassigned volunteer cannot update status
        $this->actingAs($otherVol)->patch(route('tasks.status', $task), [
            'status' => 'completed',
        ])->assertForbidden();
    }

    public function test_calendar_minutes_can_spawn_follow_up_task(): void
    {
        $po = $this->createActiveUser('po.cal@example.org', RoleName::ProjectOfficer);
        $vol = $this->createActiveUser('vol.cal@example.org', RoleName::Volunteer);

        $this->actingAs($po)->post(route('calendar.events.store'), [
            'title' => 'Weekly Coordination Call',
            'category' => 'general_team_meeting',
            'starts_at' => now()->addHour()->toDateTimeString(),
            'ends_at' => now()->addHours(2)->toDateTimeString(),
            'attendance_required' => true,
        ])->assertRedirect();

        $event = Event::where('title', 'Weekly Coordination Call')->firstOrFail();

        $this->actingAs($po)->post(route('calendar.events.minutes', $event), [
            'summary' => 'Reviewed weekly milestones.',
            'decisions' => 'Proceed to phase 2 field visit.',
            'action_item_title' => 'Prepare field kit checklist',
            'action_item_assignee_id' => $vol->id,
            'convert_to_task' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Prepare field kit checklist',
        ]);
    }

    public function test_qr_attendance_enforces_selfie_gps_and_prevents_duplicates(): void
    {
        Storage::fake('local');

        $po = $this->createActiveUser('po.att@example.org', RoleName::ProjectOfficer);
        $vol = $this->createActiveUser('vol.att@example.org', RoleName::Volunteer);

        $event = Event::create([
            'title' => 'Field Orientation',
            'category' => 'field_activities',
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHours(2),
            'organizer_id' => $po->id,
            'attendance_required' => true,
        ]);

        $this->actingAs($po)->post(route('attendance.sessions.open', $event), [
            'require_selfie' => true,
            'require_gps' => true,
            'duration_minutes' => 120,
        ])->assertRedirect();

        $session = AttendanceSession::where('event_id', $event->id)->firstOrFail();

        // 1. QR alone without selfie MUST be rejected
        $this->actingAs($po)->post(route('attendance.checkin', $session), [
            'qr_token' => $vol->qr_token,
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ])->assertSessionHasErrors('selfie');

        // 2. Valid QR + Selfie + GPS succeeds and stores evidence
        $this->actingAs($po)->post(route('attendance.checkin', $session), [
            'qr_token' => json_encode(['token' => $vol->qr_token]),
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'gps_accuracy_m' => 12.5,
            'selfie' => UploadedFile::fake()->image('selfie.jpg', 300, 300),
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'attendance_session_id' => $session->id,
            'user_id' => $vol->id,
            'qr_verified' => true,
            'status' => 'present',
        ]);

        // 3. Duplicate check-in in same session MUST be prevented
        $this->actingAs($po)->post(route('attendance.checkin', $session), [
            'qr_token' => $vol->qr_token,
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'selfie' => UploadedFile::fake()->image('selfie2.jpg', 300, 300),
        ])->assertSessionHasErrors('qr_token');

        $this->assertSame(1, Attendance::where('attendance_session_id', $session->id)->count());
    }

    public function test_sop_acknowledgment_and_confidential_complaint_isolation(): void
    {
        $po = $this->createActiveUser('po.gov@example.org', RoleName::ProjectOfficer);
        $board = $this->createActiveUser('board.gov@example.org', RoleName::Board);
        $vol = $this->createActiveUser('vol.gov@example.org', RoleName::Volunteer);

        // Publish & acknowledge SOP
        $this->actingAs($po)->post(route('sops.store'), [
            'sop_number' => 'SOP-SAFE-01',
            'title' => 'Field Safety Protocol',
            'category' => 'safety_sop',
            'version' => '1.0',
            'content' => 'Always carry first-aid kits during field visits.',
            'requires_acknowledgment' => true,
        ])->assertRedirect();

        $sop = Sop::with('latestVersion')->where('sop_number', 'SOP-SAFE-01')->firstOrFail();

        $this->actingAs($vol)->post(route('sops.acknowledge', $sop->latestVersion))->assertRedirect();
        $this->assertTrue($sop->latestVersion->isAcknowledgedBy($vol));

        // Volunteer submits anonymous Financial Concern complaint
        $this->actingAs($vol)->post(route('complaints.store'), [
            'category' => 'financial_concerns',
            'severity' => 'high',
            'subject' => 'Receipt discrepancy in field purchase',
            'description' => 'Observed unverified cash receipt.',
            'is_anonymous' => true,
            'is_confidential' => true,
        ])->assertRedirect();

        $complaint = Complaint::where('subject', 'Receipt discrepancy in field purchase')->firstOrFail();
        $this->assertNull($complaint->submitter_id);

        // PO MUST NOT be able to resolve/handle governance-escalated financial complaint
        $this->actingAs($po)->patch(route('complaints.resolve', $complaint), [
            'status' => 'resolved',
            'resolution_notes' => 'PO trying to close financial concern',
        ])->assertForbidden();

        // Board CAN handle and resolve it
        $this->actingAs($board)->patch(route('complaints.resolve', $complaint), [
            'status' => 'resolved',
            'resolution_notes' => 'Reviewed by Board audit committee.',
        ])->assertRedirect();

        $this->assertSame('resolved', $complaint->fresh()->status);
    }

    private function createActiveUser(string $email, RoleName $role): User
    {
        $org = Organization::query()->with('activeAgreement')->firstOrFail();

        $user = User::factory()->create([
            'email' => $email,
            'qr_token' => hash('sha256', Str::uuid()->toString().$email),
            'membership_status' => MembershipStatus::Active,
        ]);
        $user->assignRole($role->value);
        $user->agreementAcceptances()->create([
            'membership_agreement_id' => $org->activeAgreement->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'accepted_at' => now(),
        ]);

        return $user;
    }
}
