<?php

namespace Tests\Feature\Operations;

use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Calendar\Models\Event;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QrDualBehaviorTest extends TestCase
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

    public function test_public_scan_shows_verified_biodata_without_attendance_controls_or_private_email(): void
    {
        $vol = $this->createActiveUser('private.vol@example.org', 'Ayu Relawan', RoleName::Volunteer);

        $response = $this->get(route('member.qr.verify', ['qrToken' => $vol->qr_token]));

        $response->assertOk();
        $response->assertDontSee('private.vol@example.org');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Attendance/MemberVerify')
            ->where('isFound', true)
            ->where('isVerifiedActive', true)
            ->where('canRecordAttendance', false)
            ->where('member.name', 'Ayu Relawan')
            ->where('member.qr_token', null)
        );
    }

    public function test_po_or_admin_scan_enables_quick_attendance_and_accepts_verify_url(): void
    {
        Storage::fake('local');

        $po = $this->createActiveUser('po.qr@example.org', 'Budi PO', RoleName::ProjectOfficer);
        $vol = $this->createActiveUser('vol.qr@example.org', 'Siti Relawan', RoleName::Volunteer);

        $event = Event::create([
            'title' => 'Rapat Koordinasi Lapangan',
            'category' => 'field_activities',
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addHours(2),
            'organizer_id' => $po->id,
            'attendance_required' => true,
        ]);

        $session = AttendanceSession::create([
            'event_id' => $event->id,
            'opened_by' => $po->id,
            'session_token' => hash('sha256', 'open-session-1'),
            'require_selfie' => true,
            'require_gps' => true,
            'opens_at' => now()->subMinutes(5),
            'closes_at' => now()->addHours(2),
            'status' => 'open',
        ]);

        // PO scanning member QR gets biodata + quick attendance mode with open session
        $this->actingAs($po)
            ->get(route('member.qr.verify', ['qrToken' => $vol->qr_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Attendance/MemberVerify')
                ->where('canRecordAttendance', true)
                ->has('openSessions', 1)
            );

        // Submitting the full /member/verify/{token} URL to check-in records attendance cleanly
        $fullVerifyUrl = route('member.qr.verify', ['qrToken' => $vol->qr_token]);

        $this->actingAs($po)->post(route('attendance.checkin', $session), [
            'qr_token' => $fullVerifyUrl,
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'gps_accuracy_m' => 10.0,
            'selfie' => UploadedFile::fake()->image('selfie.jpg', 300, 300),
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'attendance_session_id' => $session->id,
            'user_id' => $vol->id,
            'qr_verified' => true,
            'status' => 'present',
        ]);
    }

    private function createActiveUser(string $email, string $name, RoleName $role): User
    {
        $org = Organization::query()->with('activeAgreement')->firstOrFail();

        $user = User::factory()->create([
            'name' => $name,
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
