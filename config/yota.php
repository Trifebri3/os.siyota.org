<?php

return [
    'keycloak' => [
        'base_url' => rtrim((string) env('KEYCLOAK_BASE_URL', 'https://id.siyota.or.id'), '/'),
        'realm' => env('KEYCLOAK_REALM', 'yota'),
        'client_id' => env('KEYCLOAK_CLIENT_ID', 'yota-os'),
        'client_secret' => env('KEYCLOAK_CLIENT_SECRET', ''),
        'redirect_uri' => env('KEYCLOAK_REDIRECT_URI', rtrim((string) env('APP_URL', 'http://localhost:8004'), '/').'/auth/yota/callback'),
        'idp_hint' => env('KEYCLOAK_IDP_HINT', 'google'),
    ],
    'core_api_url' => rtrim((string) env('YOTA_CORE_API_URL', 'http://localhost:8001/api/v1'), '/'),
    'hub_url' => rtrim((string) env('YOTA_HUB_URL', 'https://hub.siyota.or.id'), '/'),
    'public_api_key' => env('YOTA_PUBLIC_API_KEY', ''),
    'public_sync_webhook_url' => env('YOTA_PUBLIC_SYNC_WEBHOOK_URL', 'https://siyota.or.id/api/sync/yota-os'),
    'public_sync_secret' => env('YOTA_PUBLIC_SYNC_SECRET', ''),
];
