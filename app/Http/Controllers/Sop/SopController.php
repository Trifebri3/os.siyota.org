<?php

namespace App\Http\Controllers\Sop;

use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Organization\Models\Organization;
use App\Domains\Sop\Models\Sop;
use App\Domains\Sop\Models\SopAcknowledgment;
use App\Domains\Sop\Models\SopVersion;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SopController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $category = (string) $request->query('category', '');

        $sops = Sop::query()
            ->with(['latestVersion.acknowledgments', 'owner:id,name'])
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest()
            ->get()
            ->map(function (Sop $sop) use ($user) {
                $latest = $sop->latestVersion;

                return [
                    'id' => $sop->id,
                    'sop_number' => $sop->sop_number,
                    'title' => $sop->title,
                    'category' => $sop->category,
                    'category_label' => Sop::CATEGORIES[$sop->category] ?? $sop->category,
                    'status' => $sop->status,
                    'effective_date' => $sop->effective_date?->format('Y-m-d'),
                    'requires_acknowledgment' => $sop->requires_acknowledgment,
                    'owner_name' => $sop->owner?->name,
                    'latest_version' => $latest ? [
                        'id' => $latest->id,
                        'version' => $latest->version,
                        'content' => $latest->content,
                        'acknowledgments_count' => $latest->acknowledgments->count(),
                        'acknowledged_by_me' => $latest->acknowledgments->contains('user_id', $user->id),
                    ] : null,
                ];
            });

        return Inertia::render('Sop/Index', [
            'sops' => $sops,
            'categories' => collect(Sop::CATEGORIES)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'filters' => ['category' => $category],
            'canManage' => $user->can('sops.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('sops.manage'), 403);

        $validated = $request->validate([
            'sop_number' => ['required', 'string', 'max:64', 'unique:sops,sop_number'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Sop::CATEGORIES))],
            'version' => ['required', 'string', 'max:32'],
            'content' => ['required', 'string'],
            'effective_date' => ['nullable', 'date'],
            'requires_acknowledgment' => ['boolean'],
        ]);

        $organization = Organization::query()->firstOrFail();

        DB::transaction(function () use ($request, $organization, $validated) {
            $sop = Sop::create([
                'organization_id' => $organization->id,
                'sop_number' => $validated['sop_number'],
                'title' => $validated['title'],
                'category' => $validated['category'],
                'owner_id' => $request->user()->id,
                'approved_by' => $request->user()->id,
                'effective_date' => $validated['effective_date'] ?? now()->toDateString(),
                'status' => 'active',
                'requires_acknowledgment' => (bool) ($validated['requires_acknowledgment'] ?? true),
            ]);

            SopVersion::create([
                'sop_id' => $sop->id,
                'version' => $validated['version'],
                'content' => $validated['content'],
                'created_by' => $request->user()->id,
                'published_at' => now(),
                'created_at' => now(),
            ]);

            $this->auditLog->record(
                action: 'sop.published',
                actor: $request->user(),
                subject: $sop,
                description: "Published SOP {$sop->sop_number} v{$validated['version']}",
            );
        });

        return back()->with('success', 'SOP published.');
    }

    public function acknowledge(Request $request, SopVersion $version): RedirectResponse
    {
        SopAcknowledgment::firstOrCreate(
            [
                'sop_version_id' => $version->id,
                'user_id' => $request->user()->id,
            ],
            [
                'acknowledged_at' => now(),
            ]
        );

        return back()->with('success', 'SOP reading acknowledged.');
    }
}
