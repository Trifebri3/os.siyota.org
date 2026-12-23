<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Organization\Actions\PublishMembershipAgreementAction;
use App\Domains\Organization\Actions\UpdateOrganizationAction;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Requests\PublishAgreementRequest;
use App\Domains\Organization\Requests\UpdateOrganizationRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationSettingsController extends Controller
{
    public function edit(): Response
    {
        $organization = Organization::query()
            ->with(['membershipAgreements' => fn ($q) => $q->withCount('acceptances')->latest('published_at')])
            ->firstOrFail();

        $this->authorize('update', $organization);

        return Inertia::render('Admin/Organization/Settings', [
            'organizationData' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'legal_name' => $organization->legal_name ?? '',
                'tagline' => $organization->tagline ?? '',
                'description' => $organization->description ?? '',
                'vision' => $organization->vision ?? '',
                'mission' => $organization->mission ?? '',
                'email' => $organization->email ?? '',
                'phone' => $organization->phone ?? '',
                'website' => $organization->website ?? '',
                'address' => $organization->address ?? '',
                'po_approval_limit' => (int) $organization->setting('po_approval_limit', 5000000),
                'default_currency' => (string) $organization->setting('default_currency', 'IDR'),
                'public_portal_enabled' => (bool) $organization->setting('public_portal_enabled', true),
                'selfie_retention_days' => (int) $organization->setting('selfie_retention_days', 180),
            ],
            'agreements' => $organization->membershipAgreements->map(fn ($a) => [
                'id' => $a->id,
                'version' => $a->version,
                'title' => $a->title,
                'is_active' => $a->is_active,
                'acceptances_count' => $a->acceptances_count,
                'published_at' => $a->published_at?->toIso8601String(),
            ]),
        ]);
    }

    public function update(UpdateOrganizationRequest $request, UpdateOrganizationAction $action): RedirectResponse
    {
        $organization = Organization::query()->firstOrFail();
        $this->authorize('update', $organization);

        $action->execute($request->user(), $organization, $request->validated());

        return back()->with('success', 'Organization settings updated.');
    }

    public function publishAgreement(PublishAgreementRequest $request, PublishMembershipAgreementAction $action): RedirectResponse
    {
        $organization = Organization::query()->firstOrFail();
        $this->authorize('manageAgreements', $organization);

        $action->execute($request->user(), $organization, $request->validated());

        return back()->with('success', 'New Membership Agreement version published.');
    }
}
