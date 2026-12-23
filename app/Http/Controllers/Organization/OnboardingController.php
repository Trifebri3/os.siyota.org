<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Organization\Actions\CompleteOnboardingAction;
use App\Domains\Organization\Models\Organization;
use App\Domains\Organization\Requests\CompleteOnboardingRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $organization = Organization::query()->with('activeAgreement')->firstOrFail();
        $agreement = $organization->activeAgreement;

        if ($user->membership_status?->value === 'active' && ($agreement === null || $user->hasAcceptedAgreement($agreement))) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/Onboarding', [
            'userProfile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'job_title' => $user->organizationMember?->job_title ?? '',
                'bio' => $user->bio ?? '',
            ],
            'agreement' => $agreement ? [
                'id' => $agreement->id,
                'version' => $agreement->version,
                'title' => $agreement->title,
                'rights_content' => $agreement->rights_content,
                'obligations_content' => $agreement->obligations_content,
                'code_of_conduct' => $agreement->code_of_conduct,
                'confidentiality_content' => $agreement->confidentiality_content,
                'published_at' => $agreement->published_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function store(CompleteOnboardingRequest $request, CompleteOnboardingAction $action): RedirectResponse
    {
        $organization = Organization::query()->with('activeAgreement')->firstOrFail();
        $agreement = $organization->activeAgreement;

        abort_if($agreement === null, 500, 'No active membership agreement is configured.');

        $action->execute($request->user(), $agreement, $request->validated(), $request);

        return redirect()->route('dashboard')->with('success', 'Welcome! Your membership is now active.');
    }
}
