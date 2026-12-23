<?php

namespace App\Http\Controllers\Roles\ProjectOfficer;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectOfficerPublicPortalController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $projects = Project::query()
            ->with([
                'programs' => fn ($q) => $q->orderBy('name'),
                'implementationSites' => fn ($q) => $q->orderBy('name'),
            ])
            ->when($user->hasRole(RoleName::ProjectOfficer->value), fn ($q) => $q->where('project_officer_id', $user->id))
            ->latest()
            ->get();

        return Inertia::render('roles/project-officer/PublicPortalSettings', [
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'status' => $p->status->label(),
                'publication_status' => $p->publication_status?->value ?? 'internal',
                'published_at' => $p->published_at?->toIso8601String(),
                'public_sites_count' => $p->implementationSites->where('is_public', true)->where('consent_verified', true)->count(),
                'programs' => $p->programs->map(fn (Program $pr) => [
                    'id' => $pr->id,
                    'code' => $pr->code,
                    'name' => $pr->name,
                    'progress_percent' => (float) $pr->progress_percent,
                    'cover_url' => $pr->public_cover_photo_path
                        ? Storage::disk('public')->url($pr->public_cover_photo_path)
                        : null,
                    'gallery' => collect($pr->public_gallery ?? [])->map(fn ($item, $idx) => [
                        'index' => $idx,
                        'url' => ! empty($item['path']) ? Storage::disk('public')->url($item['path']) : null,
                        'caption' => $item['caption'] ?? '',
                        'uploaded_at' => $item['uploaded_at'] ?? null,
                    ])->values(),
                ])->values(),
            ])->values(),
        ]);
    }

    public function uploadProgramPhotos(Request $request, Program $program): RedirectResponse
    {
        abort_unless($request->user()->can('portal.publish'), 403);

        $validated = $request->validate([
            'cover_photo' => ['nullable', 'image', 'max:6144'],
            'gallery_photos' => ['nullable', 'array', 'max:6'],
            'gallery_photos.*' => ['image', 'max:6144'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $request->hasFile('cover_photo') && ! $request->hasFile('gallery_photos')) {
            return back()->withErrors(['cover_photo' => 'Pilih minimal satu foto sampul atau foto dokumentasi program.']);
        }

        if ($request->hasFile('cover_photo')) {
            if ($program->public_cover_photo_path && Storage::disk('public')->exists($program->public_cover_photo_path)) {
                Storage::disk('public')->delete($program->public_cover_photo_path);
            }
            $program->public_cover_photo_path = $request->file('cover_photo')->store("public-programs/{$program->id}", 'public');
        }

        $gallery = $program->public_gallery ?? [];
        if ($request->hasFile('gallery_photos')) {
            foreach ($request->file('gallery_photos') as $file) {
                $path = $file->store("public-programs/{$program->id}/gallery", 'public');
                $gallery[] = [
                    'path' => $path,
                    'caption' => trim((string) ($validated['caption'] ?? '')) ?: $program->name,
                    'uploaded_at' => now()->toIso8601String(),
                ];
            }
            $program->public_gallery = array_values($gallery);
        }

        $program->save();

        $this->auditLog->record(
            action: 'program.public_photos_updated',
            actor: $request->user(),
            subject: $program,
            description: "Memperbarui foto dokumentasi publik untuk program {$program->code} — {$program->name}",
        );

        return back()->with('success', "Foto dokumentasi publik untuk program {$program->name} berhasil diunggah dan tampil di Portal Publik.");
    }

    public function deleteGalleryPhoto(Request $request, Program $program, int $index): RedirectResponse
    {
        abort_unless($request->user()->can('portal.publish'), 403);

        $gallery = $program->public_gallery ?? [];
        if (isset($gallery[$index])) {
            if (! empty($gallery[$index]['path'])) {
                Storage::disk('public')->delete($gallery[$index]['path']);
            }
            unset($gallery[$index]);
            $program->public_gallery = array_values($gallery);
            $program->save();
        }

        return back()->with('success', 'Foto galeri publik program dihapus.');
    }
}
