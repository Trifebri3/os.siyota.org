<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicTransparencyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_transparency_api_returns_expected_contract(): void
    {
        config()->set('yota.public_api_key', '');

        $this->getJson('/api/v1/public/transparency')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'os.siyota.or.id')
            ->assertJsonStructure([
                'success',
                'source',
                'data' => [
                    'summary' => [
                        'projects_count',
                        'programs_count',
                        'public_sites_count',
                        'total_beneficiaries_target',
                        'total_beneficiaries_actual',
                        'avg_progress_percent',
                    ],
                    'projects',
                    'publicSites',
                    'verifiedImpacts',
                    'carbonSummary' => ['gross_generated_tonnes', 'avoided_tonnes'],
                    'synced_at',
                ],
            ]);
    }

    public function test_public_transparency_api_enforces_sync_key_when_configured(): void
    {
        config()->set('yota.public_api_key', 'secret-sync-key-123');

        $this->getJson('/api/v1/public/transparency')
            ->assertStatus(401);

        $this->withHeaders(['X-YOTA-SYNC-KEY' => 'secret-sync-key-123'])
            ->getJson('/api/v1/public/transparency')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
