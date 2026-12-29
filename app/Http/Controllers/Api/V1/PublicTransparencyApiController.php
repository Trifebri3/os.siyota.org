<?php

namespace App\Http\Controllers\Api\V1;

use App\Domains\PublicPortal\Services\PublicTransparencyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicTransparencyApiController extends Controller
{
    public function __construct(private readonly PublicTransparencyService $transparency) {}

    public function index(Request $request): JsonResponse
    {
        $configuredKey = (string) config('yota.public_api_key', '');
        if ($configuredKey !== '') {
            $provided = (string) $request->header('X-YOTA-SYNC-KEY', '');
            abort_unless(hash_equals($configuredKey, $provided), 401, 'Invalid sync API key.');
        }

        return response()->json([
            'success' => true,
            'source' => 'os.siyota.or.id',
            'data' => $this->transparency->buildPayload(),
        ]);
    }

    public function showProject(Request $request, string $code): JsonResponse
    {
        $configuredKey = (string) config('yota.public_api_key', '');
        if ($configuredKey !== '') {
            $provided = (string) $request->header('X-YOTA-SYNC-KEY', '');
            abort_unless(hash_equals($configuredKey, $provided), 401, 'Invalid sync API key.');
        }

        $payload = $this->transparency->buildPayload();
        $project = collect($payload['projects'])->firstWhere('code', $code);
        abort_unless($project !== null, 404, 'Published project not found.');

        $sites = collect($payload['publicSites'])->where('project_code', $code)->values()->all();

        return response()->json([
            'success' => true,
            'source' => 'os.siyota.or.id',
            'data' => [
                'project' => $project,
                'publicSites' => $sites,
                'synced_at' => $payload['synced_at'],
            ],
        ]);
    }
}
