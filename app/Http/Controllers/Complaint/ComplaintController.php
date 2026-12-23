<?php

namespace App\Http\Controllers\Complaint;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Complaint\Models\Complaint;
use App\Domains\Complaint\Models\ComplaintUpdate;
use App\Domains\Governance\Services\AuditLogService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ComplaintController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $query = Complaint::query()->with(['submitter:id,name', 'updates.actor:id,name']);

        if ($user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value])) {
            // Full confidential handler visibility
        } elseif ($user->can('complaints.handle')) {
            // Operational handler: sees own submissions + non-governance-escalated tickets
            $query->where(function ($q) use ($user) {
                $q->where('submitter_id', $user->id)
                    ->orWhereNotIn('category', Complaint::ESCALATED_CATEGORIES);
            });
        } else {
            // Regular member: sees only own non-anonymous submissions
            $query->where('submitter_id', $user->id)->where('is_anonymous', false);
        }

        $complaints = $query->latest()->get()->map(fn (Complaint $c) => [
            'id' => $c->id,
            'ticket_number' => $c->ticket_number,
            'category' => $c->category,
            'category_label' => Complaint::CATEGORIES[$c->category] ?? $c->category,
            'severity' => $c->severity,
            'subject' => $c->subject,
            'description' => $c->description,
            'status' => $c->status,
            'is_anonymous' => $c->is_anonymous,
            'is_confidential' => $c->is_confidential,
            'submitter_label' => $c->is_anonymous ? 'Anonymous' : ($c->submitter?->name ?? 'Member'),
            'resolution_notes' => $c->resolution_notes,
            'created_at' => $c->created_at?->toIso8601String(),
            'can_handle' => $user->can('handle', $c),
        ]);

        return Inertia::render('Complaints/Index', [
            'complaints' => $complaints,
            'categories' => collect(Complaint::CATEGORIES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(Complaint::CATEGORIES))],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'is_anonymous' => ['boolean'],
            'is_confidential' => ['boolean'],
        ]);

        $isAnonymous = (bool) ($validated['is_anonymous'] ?? false);

        $complaint = Complaint::create([
            'ticket_number' => 'TKT-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),
            'submitter_id' => $isAnonymous ? null : $request->user()->id,
            'is_anonymous' => $isAnonymous,
            'is_confidential' => (bool) ($validated['is_confidential'] ?? true),
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => 'open',
        ]);

        $this->auditLog->record(
            action: 'complaint.submitted',
            actor: $isAnonymous ? null : $request->user(),
            subject: $complaint,
            description: "Submitted complaint ticket {$complaint->ticket_number} ({$complaint->category})",
            properties: ['is_anonymous' => $isAnonymous, 'severity' => $complaint->severity],
        );

        return back()->with('success', "Ticket {$complaint->ticket_number} submitted securely.");
    }

    public function resolve(Request $request, Complaint $complaint): RedirectResponse
    {
        $this->authorize('handle', $complaint);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'resolved', 'closed'])],
            'resolution_notes' => ['required', 'string'],
        ]);

        $complaint->update([
            'status' => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'],
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        ComplaintUpdate::create([
            'complaint_id' => $complaint->id,
            'actor_id' => $request->user()->id,
            'note' => $validated['resolution_notes'],
            'status_after' => $validated['status'],
            'is_internal' => false,
            'created_at' => now(),
        ]);

        return back()->with('success', "Ticket {$complaint->ticket_number} updated.");
    }
}
