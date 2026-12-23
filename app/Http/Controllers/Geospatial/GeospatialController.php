<?php

namespace App\Http\Controllers\Geospatial;

use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GeospatialController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = (string) $request->query('status', '');

        $sites = ImplementationSite::query()
            ->with(['project:id,code,name', 'program:id,code,name', 'siteLeader:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->get()
            ->map(fn (ImplementationSite $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'address' => $s->address,
                'latitude' => $s->latitude,
                'longitude' => $s->longitude,
                'project_code' => $s->project?->code,
                'project_name' => $s->project?->name,
                'program_name' => $s->program?->name,
                'site_leader' => $s->siteLeader?->name,
                'beneficiary_target' => $s->beneficiary_target,
                'actual_beneficiaries' => $s->actual_beneficiaries,
                'status' => $s->status,
                'is_public' => $s->is_public,
                'consent_verified' => $s->consent_verified,
            ]);

        return Inertia::render('Map/Index', [
            'sites' => $sites,
            'filters' => ['status' => $status],
            'canManageSites' => $user->can('sites.manage'),
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'programs' => Program::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function storeSite(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('sites.manage'), 403);

        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'beneficiary_target' => ['required', 'integer', 'min:0'],
            'actual_beneficiaries' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(['planned', 'active', 'completed', 'paused'])],
            'is_public' => ['boolean'],
            'consent_verified' => ['boolean'],
        ]);

        // Privacy safeguard: a site can only be marked public if consent_verified is true
        $isPublic = (bool) ($validated['is_public'] ?? false) && (bool) ($validated['consent_verified'] ?? false);

        ImplementationSite::create([
            ...$validated,
            'site_leader_id' => $request->user()->id,
            'actual_beneficiaries' => $validated['actual_beneficiaries'] ?? 0,
            'is_public' => $isPublic,
            'consent_verified' => (bool) ($validated['consent_verified'] ?? false),
            'last_updated_at' => now(),
        ]);

        return back()->with('success', 'Implementation site pinned on map.');
    }
}
