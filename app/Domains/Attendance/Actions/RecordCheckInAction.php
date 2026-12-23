<?php

namespace App\Domains\Attendance\Actions;

use App\Domains\Attendance\Models\Attendance;
use App\Domains\Attendance\Models\AttendanceEvidence;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordCheckInAction
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Record a secure QR + Selfie + GPS check-in.
     *
     * Security guarantees:
     * - Validates open session & event schedule window.
     * - Validates active membership via personal qr_token.
     * - Prevents duplicate check-ins per session.
     * - Enforces selfie & GPS evidence when required by session (never QR alone).
     * - Stores selfie in private storage with retention_until.
     *
     * @param  array{qr_token: string, latitude?: ?float, longitude?: ?float, gps_accuracy_m?: ?float, selfie?: ?UploadedFile}  $data
     */
    public function execute(User $scanner, AttendanceSession $session, array $data): Attendance
    {
        if (! $session->isCurrentlyOpen()) {
            throw ValidationException::withMessages([
                'session' => 'Attendance session is closed or outside its scheduled window.',
            ]);
        }

        $qrToken = $this->extractToken($data['qr_token']);

        $member = User::query()
            ->where('qr_token', $qrToken)
            ->where('membership_status', MembershipStatus::Active->value)
            ->first();

        if (! $member) {
            throw ValidationException::withMessages([
                'qr_token' => 'Invalid or inactive member QR identity.',
            ]);
        }

        if (Attendance::where('attendance_session_id', $session->id)->where('user_id', $member->id)->exists()) {
            throw ValidationException::withMessages([
                'qr_token' => "{$member->name} has already checked in for this session.",
            ]);
        }

        /** @var ?UploadedFile $selfie */
        $selfie = $data['selfie'] ?? null;
        if ($session->require_selfie && $selfie === null) {
            throw ValidationException::withMessages([
                'selfie' => 'Selfie evidence is required for this attendance session (QR alone is not sufficient).',
            ]);
        }

        $lat = $data['latitude'] ?? null;
        $lng = $data['longitude'] ?? null;
        if ($session->require_gps && ($lat === null || $lng === null)) {
            throw ValidationException::withMessages([
                'latitude' => 'One-time GPS coordinates are required for this attendance session.',
            ]);
        }

        $selfiePath = $selfie ? $selfie->store("attendance/session-{$session->id}", 'local') : null;
        $retentionDays = (int) (Organization::query()->first()?->setting('selfie_retention_days', 180) ?? 180);

        return DB::transaction(function () use ($scanner, $session, $member, $selfiePath, $lat, $lng, $data, $retentionDays): Attendance {
            $now = now();
            $isLate = $session->late_after !== null && $now->greaterThan($session->late_after);

            $attendance = Attendance::create([
                'attendance_session_id' => $session->id,
                'event_id' => $session->event_id,
                'user_id' => $member->id,
                'scanner_officer_id' => $scanner->id,
                'checked_in_at' => $now,
                'qr_verified' => true,
                'status' => $isLate ? 'late' : 'present',
                'verification_status' => ($session->require_selfie || $session->require_gps) ? 'verified' : 'unverified',
            ]);

            AttendanceEvidence::create([
                'attendance_id' => $attendance->id,
                'selfie_path' => $selfiePath,
                'latitude' => $lat,
                'longitude' => $lng,
                'gps_accuracy_m' => $data['gps_accuracy_m'] ?? null,
                'captured_at' => $now,
                'retention_until' => $now->copy()->addDays($retentionDays),
                'created_at' => $now,
            ]);

            $this->auditLog->record(
                action: 'attendance.checked_in',
                actor: $scanner,
                subject: $attendance,
                description: "Checked in {$member->name} for event #{$session->event_id} ({$attendance->status})",
                properties: [
                    'member_id' => $member->id,
                    'session_id' => $session->id,
                    'has_selfie' => $selfiePath !== null,
                    'has_gps' => $lat !== null && $lng !== null,
                ],
            );

            return $attendance->load(['user:id,name,email', 'evidence']);
        });
    }

    private function extractToken(string $raw): string
    {
        $trimmed = trim($raw);

        // Support full verification URL: https://.../member/verify/{64-char-token}
        if (preg_match('#/member/verify/([A-Za-z0-9]+)#', $trimmed, $matches)) {
            return trim($matches[1]);
        }

        if (str_starts_with($trimmed, '{')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded) && isset($decoded['token']) && is_string($decoded['token'])) {
                return trim($decoded['token']);
            }
        }

        return $trimmed;
    }
}
