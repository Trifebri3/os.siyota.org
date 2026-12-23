<?php

namespace App\Http\Middleware;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Organization\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $organization = Organization::query()->first();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_path' => $user->avatar_path,
                    'avatar_url' => $user->avatar_path
                        ? (str_starts_with($user->avatar_path, 'http')
                            ? $user->avatar_path
                            : Storage::disk('public')->url($user->avatar_path))
                        : null,
                    'phone' => $user->phone,
                    'membership_status' => $user->membership_status?->value,
                    'membership_type' => $user->membership_type ?? 'non_member',
                    'membership_type_label' => ($user->membership_type ?? 'non_member') === 'yota_member'
                        ? 'Anggota YOTA'
                        : 'Non-Anggota (Undangan)',
                    'member_code' => $user->organizationMember?->member_code,
                    'job_title' => $user->organizationMember?->job_title,
                    'role' => $user->primaryRoleName(),
                    'role_label' => RoleName::tryFrom((string) $user->primaryRoleName())?->label() ?? $user->primaryRoleName(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                ] : null,
            ],
            'organization' => $organization ? [
                'id' => $organization->id,
                'name' => $organization->name,
                'tagline' => $organization->tagline,
                'logo_path' => $organization->logo_path,
            ] : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
