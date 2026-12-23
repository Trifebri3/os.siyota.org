<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class YotaCoreClient
{
    private function baseUrl(): string
    {
        return (string) config('yota.core_api_url');
    }

    /**
     * Synchronize authenticated user with YOTA Core to retrieve core_user_id & yota_id.
     *
     * @return array<string, mixed>|null
     */
    public function syncUser(string $accessToken, array $payload): ?array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(5)
            ->post($this->baseUrl().'/users', $payload);

        return $response->successful() ? $response->json('data') : null;
    }

    /**
     * Check contextual RBAC permission against YOTA Core.
     */
    public function checkPermission(
        string $accessToken,
        string $coreUserId,
        string $permission,
        ?string $contextType = null,
        ?string $contextId = null,
    ): bool {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(5)
            ->post($this->baseUrl().'/authorization/check', [
                'user_id' => $coreUserId,
                'permission' => $permission,
                'application_code' => 'os',
                'context_type' => $contextType,
                'context_id' => $contextId,
            ]);

        return $response->successful() && (bool) $response->json('data.allowed', false);
    }
}
