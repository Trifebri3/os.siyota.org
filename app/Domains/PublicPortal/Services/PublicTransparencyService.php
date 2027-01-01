<?php

namespace App\Domains\PublicPortal\Services;

use App\Domains\Carbon\Services\CarbonCalculatorService;
use App\Domains\Geospatial\Models\ImplementationSite;
use App\Domains\Impact\Models\ImpactStory;
use App\Domains\Impact\Models\ImpactValuation;
use App\Domains\Organization\Models\Organization;
use App\Domains\Project\Enums\PublicationStatus;
use App\Domains\Project\Models\Project;
use App\Domains\Task\Models\TaskAttachment;
use Illuminate\Support\Facades\Storage;

class PublicTransparencyService
{
    public function __construct(private readonly CarbonCalculatorService $carbonCalculator) {}

    /**
     * Build strictly whitelisted public transparency payload shared by
     * both the Inertia portal and the JSON API consumed by siyota.or.id.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(): array
    {
        $organization = Organization::query()->first();

        $publishedProjectsQuery = Project::query()
            ->with([
                'programs' => fn ($q) => $q->select(
                    'id',
                    'project_id',
                    'code',
                    'name',
                    'description',
                    'objectives',
                    'status',
                    'public_cover_photo_path',
                    'public_gallery',
                    'progress_percent',
                    'start_date',
                    'end_date'
                ),
            ])
            ->where('publication_status', PublicationStatus::Published->value)
            ->latest('published_at')
            ->get();

        $publishedIds = $publishedProjectsQuery->pluck('id')->all();

        $publicSitesRaw = ImplementationSite::query()
            ->with(['project:id,code,name', 'program:id,code,name'])
            ->whereIn('project_id', $publishedIds)
            ->where('is_public', true)
            ->where('consent_verified', true)
            ->get();

        $programPhotos = [];

        $publishedStories = ImpactStory::query()
            ->whereIn('project_id', $publishedIds)
            ->whereNotNull('photo_path')
            ->latest()
            ->get(['id', 'project_id', 'program_id', 'title', 'photo_path']);

        foreach ($publishedStories as $story) {
            if ($story->program_id && empty($programPhotos[$story->program_id]) && $story->photo_path) {
                $programPhotos[$story->program_id] = $this->absoluteUrl(Storage::disk('public')->url($story->photo_path));
            }
        }

        $taskImages = TaskAttachment::query()
            ->with('task:id,project_id,program_id')
            ->where('mime_type', 'like', 'image/%')
            ->whereHas('task', fn ($q) => $q->whereIn('project_id', $publishedIds))
            ->latest('created_at')
            ->limit(20)
            ->get();

        foreach ($taskImages as $att) {
            $progId = $att->task?->program_id;
            if ($progId && empty($programPhotos[$progId])) {
                $programPhotos[$progId] = $this->absoluteUrl($att->publicUrl());
            }
        }

        $totalPrograms = 0;
        $progressSum = 0.0;

        $publishedProjects = $publishedProjectsQuery->map(function (Project $p) use ($programPhotos, &$totalPrograms, &$progressSum) {
            $programs = $p->programs->map(function ($pr) use ($programPhotos, &$totalPrograms, &$progressSum) {
                $totalPrograms++;
                $progressSum += (float) $pr->progress_percent;

                return [
                    'id' => $pr->id,
                    'code' => $pr->code,
                    'name' => $pr->name,
                    'description' => $pr->description,
                    'objectives' => $pr->objectives,
                    'status' => $pr->status->label(),
                    'start_date' => $pr->start_date?->format('d M Y'),
                    'end_date' => $pr->end_date?->format('d M Y'),
                    'progress_percent' => (float) $pr->progress_percent,
                    'photo_url' => $pr->public_cover_photo_path
                        ? $this->absoluteUrl(Storage::disk('public')->url($pr->public_cover_photo_path))
                        : ($programPhotos[$pr->id] ?? null),
                    'gallery' => collect($pr->public_gallery ?? [])->map(fn ($g) => [
                        'url' => ! empty($g['path']) ? $this->absoluteUrl(Storage::disk('public')->url($g['path'])) : null,
                        'caption' => $g['caption'] ?? '',
                    ])->filter(fn ($g) => ! empty($g['url']))->values()->all(),
                ];
            })->values()->all();

            return [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'description' => $p->description,
                'objectives' => $p->objectives,
                'expected_outputs' => $p->expected_outputs,
                'expected_outcomes' => $p->expected_outcomes,
                'expected_impact' => $p->expected_impact,
                'start_date' => $p->start_date?->format('d M Y'),
                'end_date' => $p->end_date?->format('d M Y'),
                'status' => $p->status->label(),
                'target_beneficiaries' => (int) $p->target_beneficiaries,
                'programs' => $programs,
            ];
        })->values()->all();

        $publicSites = $publicSitesRaw->map(function (ImplementationSite $s) use ($programPhotos) {
            $photoUrl = $s->program_id ? ($programPhotos[$s->program_id] ?? null) : null;

            return [
                'id' => $s->id,
                'project_id' => $s->project_id,
                'project_code' => $s->project?->code,
                'project_name' => $s->project?->name,
                'program_name' => $s->program?->name,
                'name' => $s->name,
                'address' => $s->address,
                'status' => $s->status,
                'beneficiary_target' => (int) $s->beneficiary_target,
                'actual_beneficiaries' => (int) $s->actual_beneficiaries,
                'latitude' => (float) $s->latitude,
                'longitude' => (float) $s->longitude,
                'photo_url' => $photoUrl,
            ];
        })->values()->all();

        $verifiedImpacts = ImpactValuation::query()
            ->with('adjustment')
            ->whereIn('project_id', $publishedIds)
            ->where('verification_status', 'verified')
            ->get()
            ->map(fn ($v) => [
                'type' => $v->valuation_type,
                'outcome_name' => $v->outcome_name,
                'calculated_ratio' => (float) ($v->adjustment?->calculated_ratio ?? 0),
            ])->values()->all();

        $carbonTotals = [
            'gross_generated_tonnes' => 0.0,
            'avoided_tonnes' => 0.0,
        ];
        foreach ($publishedIds as $pid) {
            $c = $this->carbonCalculator->summarize($pid);
            $carbonTotals['gross_generated_tonnes'] += $c['gross_generated_tonnes'];
            $carbonTotals['avoided_tonnes'] += $c['avoided_tonnes'];
        }

        return $this->redactMonetaryRecursive([
            'organizationProfile' => $organization ? [
                'name' => $organization->name,
                'tagline' => $organization->tagline,
                'description' => $organization->description,
                'vision' => $organization->vision,
                'mission' => $organization->mission,
                'website' => $organization->website,
            ] : null,
            'summary' => [
                'projects_count' => count($publishedProjects),
                'programs_count' => $totalPrograms,
                'public_sites_count' => count($publicSites),
                'total_beneficiaries_target' => (int) collect($publishedProjects)->sum('target_beneficiaries'),
                'total_beneficiaries_actual' => (int) collect($publicSites)->sum('actual_beneficiaries'),
                'avg_progress_percent' => $totalPrograms > 0 ? round($progressSum / $totalPrograms, 1) : 0.0,
            ],
            'projects' => $publishedProjects,
            'publicSites' => $publicSites,
            'verifiedImpacts' => $verifiedImpacts,
            'carbonSummary' => [
                'gross_generated_tonnes' => round($carbonTotals['gross_generated_tonnes'], 4),
                'avoided_tonnes' => round($carbonTotals['avoided_tonnes'], 4),
            ],
            'synced_at' => now()->toIso8601String(),
        ]);
    }

    private function redactMonetaryRecursive(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->redactMonetaryRecursive($v);
            }

            return $value;
        }

        if (is_string($value) && $value !== '') {
            return preg_replace(
                '/(?:[≤≥<>~≈]*\s*(?:Rp\.?|IDR|USD|\$)\s*[0-9][0-9.,]*(?:\s*(?:juta|miliar|milyar|ribu|rb|jt|k|m|b))?)/iu',
                '[nominal disensor]',
                $value
            ) ?? $value;
        }

        return $value;
    }

    private function absoluteUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }
}
