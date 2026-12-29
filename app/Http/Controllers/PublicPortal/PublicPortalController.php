<?php

namespace App\Http\Controllers\PublicPortal;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Project\Models\Project;
use App\Domains\PublicPortal\Services\PublicTransparencyService;
use App\Http\Controllers\Controller;
use App\Services\SiyotaWebSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PublicPortalController extends Controller
{
    public function __construct(
        private readonly PublicTransparencyService $transparency,
        private readonly SiyotaWebSyncService $webSync,
    ) {}

    public function index(): Response
    {
        return Inertia::render('roles/public/Portal', $this->transparency->buildPayload());
    }

    private function canSyncOrPublishArticle(Request $request, Project $project): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        return $user->can('portal.publish')
            || $user->id === $project->project_officer_id
            || $user->hasAnyRole([RoleName::SuperAdmin->value, RoleName::Board->value, RoleName::Advisor->value]);
    }

    public function publishProject(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->can('portal.publish'), 403);

        $validated = $request->validate([
            'publication_status' => ['required', 'in:internal,published'],
        ]);

        $project->update([
            'publication_status' => $validated['publication_status'],
            'published_at' => $validated['publication_status'] === 'published' ? now() : null,
        ]);

        if ($validated['publication_status'] === 'published') {
            $this->webSync->syncProject($project);
        }

        // Notify siyota.or.id to immediately refresh its cached transparency snapshot
        $webhookUrl = (string) config('yota.public_sync_webhook_url', '');
        if ($webhookUrl !== '') {
            try {
                Http::timeout(3)
                    ->withHeaders(['X-YOTA-SYNC-SECRET' => (string) config('yota.public_sync_secret', '')])
                    ->post($webhookUrl, ['event' => 'project.publication.updated', 'project_code' => $project->code]);
            } catch (Throwable) {
                // Non-blocking: siyota.or.id will also auto-refresh on cache TTL
            }
        }

        return back()->with('success', "Project publication status set to {$validated['publication_status']} & synced to siyota.or.id.");
    }

    public function syncProjectToWeb(Request $request, Project $project): RedirectResponse
    {
        abort_unless($this->canSyncOrPublishArticle($request, $project), 403);

        $result = $this->webSync->syncProject($project);

        if ($result['ok']) {
            return back()->with('success', $result['message'] . (! empty($result['url']) ? ' (' . $result['url'] . ')' : ''));
        }

        return back()->with('error', $result['message']);
    }

    public function publishArticleToWeb(Request $request, Project $project): RedirectResponse
    {
        abort_unless($this->canSyncOrPublishArticle($request, $project), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'in:berita_resmi,kegiatan_yota,edukasi,lingkungan,bencana'],
            'description' => ['required', 'string', 'max:1000'],
            'content' => ['required', 'string', 'min:30'],
            'banner_url' => ['nullable', 'url', 'max:1000'],
        ]);

        $result = $this->webSync->publishArticle($project, $validated, $request->user()->name);

        if ($result['ok']) {
            return back()->with('success', $result['message'] . (! empty($result['url']) ? ' -> ' . $result['url'] : ''));
        }

        return back()->with('error', $result['message']);
    }
}
