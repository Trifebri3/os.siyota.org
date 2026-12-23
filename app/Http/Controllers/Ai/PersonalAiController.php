<?php

namespace App\Http\Controllers\Ai;

use App\Domains\Ai\Models\AiActionProposal;
use App\Domains\Ai\Models\LinkedinContentDraft;
use App\Domains\Ai\Models\UserAiSetting;
use App\Domains\Ai\Models\UserLinkedinAccount;
use App\Domains\Ai\Services\PersonalAiOrchestratorService;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PersonalAiController extends Controller
{
    public function __construct(private readonly PersonalAiOrchestratorService $orchestrator) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $aiSetting = UserAiSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'provider' => 'gemini',
                'model' => 'gemini-2.5-flash',
                'persona_name' => 'IMPACT AI Assistant',
            ]
        );

        $linkedin = UserLinkedinAccount::firstOrCreate(
            ['user_id' => $user->id],
            ['status' => 'disconnected']
        );

        $proposals = AiActionProposal::with('project:id,code,name')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (AiActionProposal $p) => [
                'id' => $p->id,
                'project_code' => $p->project?->code,
                'input_mode' => $p->input_mode,
                'user_input' => $p->user_input,
                'ai_summary' => $p->ai_summary,
                'proposal_type' => $p->proposal_type,
                'payload' => $p->payload,
                'status' => $p->status,
                'execution_note' => $p->execution_note,
                'executed_at' => $p->executed_at?->toIso8601String(),
                'created_at' => $p->created_at?->toIso8601String(),
            ]);

        $drafts = LinkedinContentDraft::with('project:id,code,name')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (LinkedinContentDraft $d) => [
                'id' => $d->id,
                'project_code' => $d->project?->code,
                'source_type' => $d->source_type,
                'title' => $d->title,
                'caption' => $d->caption,
                'scheduled_at' => $d->scheduled_at?->toIso8601String(),
                'status' => $d->status,
                'error_message' => $d->error_message,
                'published_at' => $d->published_at?->toIso8601String(),
                'created_at' => $d->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Ai/Workspace', [
            'aiSetting' => [
                'provider' => $aiSetting->provider,
                'has_api_key' => ! empty($aiSetting->encrypted_api_key),
                'model' => $aiSetting->model,
                'persona_name' => $aiSetting->persona_name,
                'communication_style' => $aiSetting->communication_style,
                'custom_system_prompt' => $aiSetting->custom_system_prompt ?? '',
                'language' => $aiSetting->language,
                'formality' => $aiSetting->formality,
                'response_length' => $aiSetting->response_length,
                'auto_execute_low_risk' => $aiSetting->auto_execute_low_risk,
                'requests_count' => $aiSetting->requests_count,
                'last_used_at' => $aiSetting->last_used_at?->toIso8601String(),
            ],
            'linkedin' => [
                'status' => $linkedin->status,
                'profile_name' => $linkedin->profile_name,
                'profile_email' => $linkedin->profile_email,
                'avatar_url' => $linkedin->avatar_url,
                'auto_draft_on_task' => $linkedin->auto_draft_on_task,
                'auto_draft_on_milestone' => $linkedin->auto_draft_on_milestone,
                'auto_draft_on_event' => $linkedin->auto_draft_on_event,
                'auto_publish_enabled' => $linkedin->auto_publish_enabled,
                'oauth_configured' => ! empty(config('services.linkedin.client_id')),
            ],
            'proposals' => $proposals,
            'drafts' => $drafts,
            'projects' => Project::orderBy('name')->get(['id', 'code', 'name']),
            'canCreateTasks' => $user->can('tasks.create'),
        ]);
    }

    public function saveAiSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:300'],
            'clear_api_key' => ['nullable', 'boolean'],
            'model' => ['required', Rule::in(['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash'])],
            'persona_name' => ['required', 'string', 'max:100'],
            'communication_style' => ['required', 'string', 'max:255'],
            'custom_system_prompt' => ['nullable', 'string', 'max:3000'],
            'language' => ['required', Rule::in(['id', 'en'])],
            'formality' => ['required', Rule::in(['casual', 'professional', 'formal'])],
            'response_length' => ['required', Rule::in(['concise', 'balanced', 'detailed'])],
            'auto_execute_low_risk' => ['required', 'boolean'],
        ]);

        $setting = UserAiSetting::firstOrCreate(['user_id' => $request->user()->id]);
        $setting->model = $validated['model'];
        $setting->persona_name = $validated['persona_name'];
        $setting->communication_style = $validated['communication_style'];
        $setting->custom_system_prompt = $validated['custom_system_prompt'] ?? null;
        $setting->language = $validated['language'];
        $setting->formality = $validated['formality'];
        $setting->response_length = $validated['response_length'];
        $setting->auto_execute_low_risk = $validated['auto_execute_low_risk'];

        if (! empty($validated['clear_api_key'])) {
            $setting->encrypted_api_key = null;
        } elseif (! empty($validated['api_key'])) {
            $setting->encrypted_api_key = trim($validated['api_key']);
        }

        $setting->save();

        return back()->with('success', 'Konfigurasi Personal AI Anda berhasil disimpan (API Key terenkripsi aman di backend).');
    }

    public function analyze(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'input_mode' => ['required', Rule::in(['text', 'voice'])],
            'user_input' => ['required', 'string', 'max:5000'],
            'auto_execute' => ['nullable', 'boolean'],
        ]);

        $setting = UserAiSetting::firstOrCreate(['user_id' => $request->user()->id]);
        $project = ! empty($validated['project_id']) ? Project::find($validated['project_id']) : null;

        $result = $this->orchestrator->analyzeAndPropose(
            user: $request->user(),
            setting: $setting,
            input: $validated['user_input'],
            inputMode: $validated['input_mode'],
            project: $project,
            autoExecute: (bool) ($validated['auto_execute'] ?? true),
        );

        $execCount = count($result['executed']);
        $propCount = count($result['proposals']);

        if ($execCount > 0) {
            return back()->with('success', "Virtual Asisten otomatis menginput {$execCount} data dari perintah Anda!");
        }

        return back()->with('success', "AI menghasilkan {$propCount} usulan tindakan terstruktur. Silakan tinjau dan setujui.");
    }

    public function quickCommand(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_input' => ['required', 'string', 'max:4000'],
            'input_mode' => ['nullable', Rule::in(['text', 'voice'])],
            'auto_execute' => ['nullable', 'boolean'],
        ]);

        $setting = UserAiSetting::firstOrCreate(['user_id' => $request->user()->id]);
        $project = Project::first();

        $result = $this->orchestrator->analyzeAndPropose(
            user: $request->user(),
            setting: $setting,
            input: $validated['user_input'],
            inputMode: $validated['input_mode'] ?? 'text',
            project: $project,
            autoExecute: (bool) ($validated['auto_execute'] ?? true),
        );

        return response()->json([
            'summary' => $result['summary'],
            'executed' => $result['executed'],
            'pending_count' => collect($result['proposals'])->where('status', 'pending')->count(),
        ]);
    }

    public function approveProposal(Request $request, AiActionProposal $proposal): RedirectResponse
    {
        abort_unless($proposal->user_id === $request->user()->id, 403);
        $note = $this->orchestrator->executeProposal($request->user(), $proposal);

        return back()->with('success', $note);
    }

    public function rejectProposal(Request $request, AiActionProposal $proposal): RedirectResponse
    {
        abort_unless($proposal->user_id === $request->user()->id, 403);
        $proposal->update(['status' => 'rejected', 'execution_note' => 'Ditolak oleh pengguna.']);

        return back()->with('success', 'Usulan AI ditandai ditolak.');
    }

    public function connectLinkedin(Request $request): RedirectResponse
    {
        $clientId = config('services.linkedin.client_id');
        if (empty($clientId)) {
            return back()->with('error', 'LINKEDIN_CLIENT_ID belum dikonfigurasi di .env server oleh administrator.');
        }

        $state = Str::random(40);
        $request->session()->put('linkedin_oauth_state', $state);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => route('ai.linkedin.callback'),
            'state' => $state,
            'scope' => 'openid profile email w_member_social',
        ]);

        return redirect()->away('https://www.linkedin.com/oauth/v2/authorization?'.$query);
    }

    public function linkedinCallback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('linkedin_oauth_state');
        if (! $expectedState || $expectedState !== $request->query('state') || ! $request->filled('code')) {
            return redirect()->route('ai.workspace')->with('error', 'Otorisasi LinkedIn dibatalkan atau state tidak valid.');
        }

        $tokenRes = Http::asForm()->post('https://www.linkedin.com/oauth/v2/accessToken', [
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
            'redirect_uri' => route('ai.linkedin.callback'),
            'client_id' => config('services.linkedin.client_id'),
            'client_secret' => config('services.linkedin.client_secret'),
        ]);

        if (! $tokenRes->successful()) {
            return redirect()->route('ai.workspace')->with('error', 'Gagal menukar kode OAuth LinkedIn.');
        }

        $accessToken = (string) $tokenRes->json('access_token');
        $expiresIn = (int) $tokenRes->json('expires_in', 5184000);

        $profileRes = Http::withToken($accessToken)->get('https://api.linkedin.com/v2/userinfo');
        $profile = $profileRes->successful() ? $profileRes->json() : [];

        UserLinkedinAccount::updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'linkedin_member_urn' => isset($profile['sub']) ? 'urn:li:person:'.$profile['sub'] : null,
                'profile_name' => $profile['name'] ?? $request->user()->name,
                'profile_email' => $profile['email'] ?? $request->user()->email,
                'avatar_url' => $profile['picture'] ?? null,
                'encrypted_access_token' => $accessToken,
                'token_expires_at' => now()->addSeconds($expiresIn),
                'status' => 'connected',
            ]
        );

        return redirect()->route('ai.workspace')->with('success', 'Akun LinkedIn pribadi Anda berhasil terhubung melalui OAuth 2.0!');
    }

    public function disconnectLinkedin(Request $request): RedirectResponse
    {
        UserLinkedinAccount::where('user_id', $request->user()->id)->update([
            'encrypted_access_token' => null,
            'encrypted_refresh_token' => null,
            'status' => 'disconnected',
        ]);

        return back()->with('success', 'Koneksi LinkedIn pribadi Anda telah diputuskan dan token dihapus.');
    }

    public function saveLinkedinPreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'auto_draft_on_task' => ['required', 'boolean'],
            'auto_draft_on_milestone' => ['required', 'boolean'],
            'auto_draft_on_event' => ['required', 'boolean'],
            'auto_publish_enabled' => ['required', 'boolean'],
        ]);

        UserLinkedinAccount::updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated
        );

        return back()->with('success', 'Preferensi otomatisasi LinkedIn pribadi berhasil disimpan.');
    }

    public function updateDraft(Request $request, LinkedinContentDraft $draft): RedirectResponse
    {
        abort_unless($draft->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'caption' => ['required', 'string', 'max:3000'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $draft->update([
            ...$validated,
            'status' => ! empty($validated['scheduled_at']) ? 'scheduled' : 'approved',
        ]);

        return back()->with('success', 'Draft konten LinkedIn diperbarui.');
    }

    public function publishDraft(Request $request, LinkedinContentDraft $draft): RedirectResponse
    {
        abort_unless($draft->user_id === $request->user()->id, 403);

        $account = UserLinkedinAccount::where('user_id', $request->user()->id)
            ->where('status', 'connected')
            ->first();

        if (! $account || empty($account->encrypted_access_token) || empty($account->linkedin_member_urn)) {
            return back()->with('error', 'Hubungkan akun LinkedIn pribadi Anda terlebih dahulu melalui OAuth 2.0 sebelum memublikasikan.');
        }

        $res = Http::withToken($account->encrypted_access_token)
            ->withHeaders(['X-Restli-Protocol-Version' => '2.0.0'])
            ->post('https://api.linkedin.com/v2/ugcPosts', [
                'author' => $account->linkedin_member_urn,
                'lifecycleState' => 'PUBLISHED',
                'specificContent' => [
                    'com.linkedin.ugc.ShareContent' => [
                        'shareCommentary' => ['text' => $draft->caption],
                        'shareMediaCategory' => 'NONE',
                    ],
                ],
                'visibility' => [
                    'com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC',
                ],
            ]);

        if (! $res->successful()) {
            $draft->update([
                'status' => 'failed',
                'error_message' => 'LinkedIn API menolak publikasi (periksa izin w_member_social): '.$res->status(),
            ]);

            return back()->with('error', 'Gagal memublikasikan ke LinkedIn. Periksa izin w_member_social akun Anda.');
        }

        $draft->update([
            'status' => 'published',
            'linkedin_post_urn' => (string) $res->header('x-restli-id'),
            'published_at' => now(),
            'error_message' => null,
        ]);

        return back()->with('success', 'Konten berhasil dipublikasikan ke profil LinkedIn Anda!');
    }
}
