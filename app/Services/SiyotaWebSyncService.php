<?php

namespace App\Services;

use App\Domains\Project\Models\Project;
use Illuminate\Support\Facades\Http;
use Throwable;

class SiyotaWebSyncService
{
    private function baseWebhookUrl(): string
    {
        $url = trim((string) config('yota.public_sync_webhook_url', 'https://siyota.or.id/api/sync/yota-os'));
        return rtrim($url !== '' ? $url : 'https://siyota.or.id/api/sync/yota-os', '/');
    }

    private function headers(): array
    {
        $secret = (string) config('yota.public_sync_secret', '');
        return $secret !== '' ? ['X-YOTA-SYNC-SECRET' => $secret] : [];
    }

    /**
     * Push live project status, progress %, beneficiaries & impact metrics to siyota.or.id.
     *
     * @return array{ok: bool, message: string, url?: string|null}
     */
    public function syncProject(Project $project): array
    {
        $project->loadMissing(['programs', 'projectOfficer:id,name']);
        $avgProgress = $project->programs->count() > 0
            ? round((float) $project->programs->avg('progress_percent'), 1)
            : 0.0;

        $payload = [
            'code' => $project->code,
            'name' => $project->name,
            'description' => $project->description ?? '',
            'objectives' => $project->objectives ?? ($project->description ?? ''),
            'impact_summary' => $project->objectives ?? ($project->description ?? $project->name),
            'status' => $project->status->value,
            'target_beneficiaries' => (int) ($project->target_beneficiaries ?? 0),
            'actual_beneficiaries' => (int) ($project->target_beneficiaries ?? 0),
            'progress_percent' => $avgProgress,
            'programs_count' => $project->programs->count(),
            'start_date' => $project->start_date?->format('Y-m-d'),
            'end_date' => $project->end_date?->format('Y-m-d'),
        ];

        try {
            $resp = Http::timeout(10)
                ->acceptJson()
                ->withHeaders($this->headers())
                ->post($this->baseWebhookUrl() . '/project', $payload);

            if ($resp->successful()) {
                return [
                    'ok' => true,
                    'message' => (string) ($resp->json('message') ?? 'Program & dampak tersinkron ke siyota.or.id.'),
                    'url' => $resp->json('program_url'),
                ];
            }

            return [
                'ok' => false,
                'message' => 'Gagal sinkron ke siyota.or.id (HTTP ' . $resp->status() . ').',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Koneksi ke siyota.or.id gagal: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Publish an article directly from a YOTA OS Project to siyota.or.id/publications/{slug}.
     *
     * @param  array<string, mixed>  $data
     * @return array{ok: bool, message: string, url?: string|null}
     */
    public function publishArticle(Project $project, array $data, string $authorName): array
    {
        $payload = [
            'title' => $data['title'],
            'type' => $data['type'] ?? 'kegiatan_yota',
            'description' => $data['description'],
            'content' => $data['content'],
            'author' => $authorName . ' (PO · ' . $project->code . ')',
            'banner_url' => $data['banner_url'] ?? null,
            'project_code' => $project->code,
            'published_at' => now()->toIso8601String(),
        ];

        try {
            $resp = Http::timeout(12)
                ->acceptJson()
                ->withHeaders($this->headers())
                ->post($this->baseWebhookUrl() . '/article', $payload);

            if ($resp->successful()) {
                return [
                    'ok' => true,
                    'message' => (string) ($resp->json('message') ?? 'Artikel berhasil dipublikasikan ke siyota.or.id!'),
                    'url' => $resp->json('url'),
                ];
            }

            return [
                'ok' => false,
                'message' => 'Gagal publish artikel ke siyota.or.id (HTTP ' . $resp->status() . ').',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Koneksi ke siyota.or.id gagal: ' . $e->getMessage(),
            ];
        }
    }
}
