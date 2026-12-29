<?php

namespace App\Http\Controllers\PublicPortal;

use App\Domains\Project\Models\Project;
use App\Domains\PublicPortal\Services\PublicTransparencyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PublicPortalController extends Controller
{
    public function __construct(private readonly PublicTransparencyService $transparency) {}

    public function index(): Response
    {
        return Inertia::render('roles/public/Portal', $this->transparency->buildPayload());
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

        return back()->with('success', "Project publication status set to {$validated['publication_status']}.");
    }
}
