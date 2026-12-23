<?php

namespace App\Http\Controllers\Attendance;

use App\Domains\Attendance\Actions\RecordCheckInAction;
use App\Domains\Attendance\Models\Attendance;
use App\Domains\Attendance\Models\AttendanceSession;
use App\Domains\Calendar\Models\Event;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canScan = $user->can('attendance.scan');

        $myAttendance = Attendance::query()
            ->with(['event:id,title,starts_at,location', 'evidence'])
            ->where('user_id', $user->id)
            ->latest('checked_in_at')
            ->limit(25)
            ->get()
            ->map(fn (Attendance $a) => [
                'id' => $a->id,
                'event_title' => $a->event?->title,
                'checked_in_at' => $a->checked_in_at->toIso8601String(),
                'checked_out_at' => $a->checked_out_at?->toIso8601String(),
                'status' => $a->status,
                'verification_status' => $a->verification_status,
                'has_selfie' => $a->evidence?->selfie_path !== null,
                'has_gps' => $a->evidence?->latitude !== null,
            ]);

        $sessions = $canScan
            ? AttendanceSession::query()
                ->with(['event:id,title,starts_at', 'attendances.user:id,name', 'attendances.evidence'])
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (AttendanceSession $s) => [
                    'id' => $s->id,
                    'event_id' => $s->event_id,
                    'event_title' => $s->event?->title,
                    'status' => $s->status,
                    'is_open_now' => $s->isCurrentlyOpen(),
                    'require_selfie' => $s->require_selfie,
                    'require_gps' => $s->require_gps,
                    'opens_at' => $s->opens_at->toIso8601String(),
                    'closes_at' => $s->closes_at->toIso8601String(),
                    'attendances_count' => $s->attendances->count(),
                    'records' => $s->attendances->map(fn ($r) => [
                        'id' => $r->id,
                        'member_name' => $r->user?->name,
                        'checked_in_at' => $r->checked_in_at->toIso8601String(),
                        'checked_out_at' => $r->checked_out_at?->toIso8601String(),
                        'status' => $r->status,
                        'verification_status' => $r->verification_status,
                        'latitude' => $r->evidence?->latitude,
                        'longitude' => $r->evidence?->longitude,
                    ]),
                ])
            : collect();

        $events = $canScan
            ? Event::orderByDesc('starts_at')->limit(20)->get(['id', 'title', 'starts_at'])
            : collect();

        return Inertia::render('Attendance/Index', [
            'canScan' => $canScan,
            'myAttendance' => $myAttendance,
            'sessions' => $sessions,
            'events' => $events,
        ]);
    }

    public function openSession(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.scan'), 403);

        $validated = $request->validate([
            'require_selfie' => ['boolean'],
            'require_gps' => ['boolean'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:720'],
            'late_after_minutes' => ['nullable', 'integer', 'min:5', 'max:360'],
        ]);

        $now = now();
        $duration = (int) ($validated['duration_minutes'] ?? 180);

        AttendanceSession::create([
            'event_id' => $event->id,
            'opened_by' => $request->user()->id,
            'session_token' => hash('sha256', Str::random(40).$event->id.microtime(true)),
            'allow_self_checkin' => false,
            'require_selfie' => (bool) ($validated['require_selfie'] ?? true),
            'require_gps' => (bool) ($validated['require_gps'] ?? true),
            'opens_at' => $now->copy()->subMinutes(5),
            'closes_at' => $now->copy()->addMinutes($duration),
            'late_after' => isset($validated['late_after_minutes'])
                ? $now->copy()->addMinutes((int) $validated['late_after_minutes'])
                : null,
            'status' => 'open',
        ]);

        return back()->with('success', "Attendance session opened for {$event->title}.");
    }

    public function checkIn(Request $request, AttendanceSession $session, RecordCheckInAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.scan'), 403);

        $validated = $request->validate([
            'qr_token' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'gps_accuracy_m' => ['nullable', 'numeric', 'min:0'],
            'selfie' => ['nullable', 'image', 'max:5120'],
        ]);

        $action->execute($request->user(), $session, [
            ...$validated,
            'selfie' => $request->file('selfie'),
        ]);

        return back()->with('success', 'Member check-in verified and recorded.');
    }

    public function checkOut(Request $request, Attendance $attendance): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.scan'), 403);

        $attendance->update(['checked_out_at' => now()]);

        return back()->with('success', 'Check-out recorded.');
    }
}
