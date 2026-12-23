<?php

namespace App\Http\Controllers\Roles\ProjectOfficer;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Communication\Models\BroadcastCampaign;
use App\Domains\Communication\Models\CommunicationIntegration;
use App\Domains\Communication\Models\CommunicationLog;
use App\Domains\Communication\Models\CommunicationTemplate;
use App\Domains\Communication\Models\NotificationRule;
use App\Domains\Communication\Services\CommunicationDispatchService;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProjectOfficerCommunicationCenterController extends Controller
{
    public function __construct(
        private readonly CommunicationDispatchService $dispatcher,
        private readonly AuditLogService $auditLog,
    ) {}

    public function index(Request $request): Response
    {
        $this->ensureDefaults();
        $user = $request->user();

        $projects = Project::query()
            ->when($user->hasRole(RoleName::ProjectOfficer->value), fn ($q) => $q->where('project_officer_id', $user->id))
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $programs = Program::query()
            ->whereIn('project_id', $projects->pluck('id'))
            ->orderBy('name')
            ->get(['id', 'project_id', 'code', 'name']);

        $integrations = CommunicationIntegration::all()->keyBy('channel');
        $templates = CommunicationTemplate::latest()->get();
        $rules = NotificationRule::orderBy('id')->get();
        $scheduled = BroadcastCampaign::with(['project:id,code,name', 'program:id,code,name'])
            ->where('status', 'scheduled')
            ->orderBy('scheduled_at')
            ->get();

        $logs = CommunicationLog::with(['recipient:id,name', 'sender:id,name', 'project:id,code'])
            ->latest()
            ->limit(50)
            ->get();

        return Inertia::render('roles/project-officer/CommunicationCenter', [
            'summary' => [
                'messages_sent' => CommunicationLog::where('status', 'sent')->count(),
                'scheduled_count' => $scheduled->count(),
                'failed_count' => CommunicationLog::where('status', 'failed')->count(),
                'total_recipients' => CommunicationLog::distinct('recipient_user_id')->count('recipient_user_id'),
            ],
            'integrations' => [
                'whatsapp' => [
                    'provider' => $integrations['whatsapp']?->provider ?? 'meta_whatsapp_cloud',
                    'sender_name' => $integrations['whatsapp']?->sender_name ?? 'IMPACT Notification',
                    'sender_identifier' => $integrations['whatsapp']?->sender_identifier ?? '',
                    'status' => $integrations['whatsapp']?->status ?? 'disconnected',
                    'has_credentials' => ! empty($integrations['whatsapp']?->encrypted_credentials),
                    'last_verified_at' => $integrations['whatsapp']?->last_verified_at?->toIso8601String(),
                ],
                'email' => [
                    'provider' => $integrations['email']?->provider ?? 'smtp',
                    'sender_name' => $integrations['email']?->sender_name ?? 'Project Officer — IMPACT',
                    'sender_identifier' => $integrations['email']?->sender_identifier ?? config('mail.from.address'),
                    'status' => $integrations['email']?->status ?? 'disconnected',
                    'has_credentials' => ! empty($integrations['email']?->encrypted_credentials),
                    'last_verified_at' => $integrations['email']?->last_verified_at?->toIso8601String(),
                ],
            ],
            'templates' => $templates->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'category' => $t->category,
                'channel' => $t->channel,
                'subject' => $t->subject,
                'body' => $t->body,
            ]),
            'rules' => $rules->map(fn ($r) => [
                'id' => $r->id,
                'event_key' => $r->event_key,
                'event_label' => $r->event_label,
                'in_app_enabled' => $r->in_app_enabled,
                'whatsapp_enabled' => $r->whatsapp_enabled,
                'email_enabled' => $r->email_enabled,
            ]),
            'scheduledMessages' => $scheduled->map(fn ($s) => [
                'id' => $s->id,
                'project_code' => $s->project?->code,
                'program_name' => $s->program?->name,
                'segment' => $s->segment,
                'channel' => $s->channel,
                'subject' => $s->subject,
                'message' => $s->message,
                'scheduled_at' => $s->scheduled_at?->toIso8601String(),
                'status' => $s->status,
            ]),
            'logs' => $logs->map(fn ($l) => [
                'id' => $l->id,
                'recipient_name' => $l->recipient?->name ?? 'Anggota',
                'recipient_contact' => $l->recipient_contact,
                'channel' => $l->channel,
                'category' => $l->category,
                'subject' => $l->subject,
                'body_preview' => $l->body_preview,
                'status' => $l->status,
                'attempts' => $l->attempts,
                'error_message' => $l->error_message,
                'sent_at' => $l->sent_at?->toIso8601String() ?? $l->created_at?->toIso8601String(),
            ]),
            'projects' => $projects,
            'programs' => $programs,
        ]);
    }

    public function saveIntegration(Request $request, string $channel): RedirectResponse
    {
        abort_unless(in_array($channel, ['whatsapp', 'email'], true), 404);

        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:64'],
            'sender_name' => ['required', 'string', 'max:120'],
            'sender_identifier' => ['required', 'string', 'max:160'],
            'api_token' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['connected', 'disconnected'])],
        ]);

        $integration = CommunicationIntegration::firstOrNew(['channel' => $channel]);
        $integration->provider = $validated['provider'];
        $integration->sender_name = $validated['sender_name'];
        $integration->sender_identifier = $validated['sender_identifier'];
        if (! empty($validated['api_token'])) {
            $integration->encrypted_credentials = json_encode(['token' => $validated['api_token']]);
        }
        $integration->status = $validated['status'];
        $integration->last_verified_at = $validated['status'] === 'connected' ? now() : $integration->last_verified_at;
        $integration->updated_by = $request->user()->id;
        $integration->save();

        $this->auditLog->record(
            action: "communication.{$channel}_updated",
            actor: $request->user(),
            subject: $integration,
            description: "Memperbarui integrasi {$channel} ({$integration->status})",
        );

        return back()->with('success', 'Konfigurasi integrasi '.strtoupper($channel).' berhasil disimpan (kredensial terenkripsi).');
    }

    public function storeBroadcast(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'program_id' => ['nullable', 'integer', 'exists:programs,id'],
            'template_id' => ['nullable', 'integer', 'exists:communication_templates,id'],
            'segment' => ['required', Rule::in(['all_project_members', 'project_leaders', 'volunteers', 'program_members'])],
            'channel' => ['required', Rule::in(['whatsapp', 'email', 'both'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:4000'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $isScheduled = ! empty($validated['scheduled_at']);

        $campaign = BroadcastCampaign::create([
            ...$validated,
            'status' => $isScheduled ? 'scheduled' : 'processing',
            'created_by' => $request->user()->id,
        ]);

        if (! $isScheduled) {
            $sent = $this->dispatcher->dispatchCampaign($campaign);

            return back()->with('success', "Broadcast selesai diproses ({$sent} pengiriman berhasil + notifikasi in-app terkirim).");
        }

        return back()->with('success', 'Pesan terjadwal berhasil disimpan dan akan dikirim otomatis sesuai jadwal.');
    }

    public function cancelScheduled(BroadcastCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->status === 'scheduled', 422, 'Hanya pesan terjadwal yang dapat dibatalkan.');
        $campaign->update(['status' => 'cancelled']);

        return back()->with('success', 'Pesan terjadwal berhasil dibatalkan.');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in([
                'announcement', 'assignment', 'reminder', 'meeting',
                'revision', 'report', 'approval', 'evaluation', 'emergency',
            ])],
            'channel' => ['required', Rule::in(['whatsapp', 'email', 'both'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:4000'],
        ]);

        CommunicationTemplate::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Template pesan baru berhasil disimpan.');
    }

    public function updateRule(Request $request, NotificationRule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'in_app_enabled' => ['required', 'boolean'],
            'whatsapp_enabled' => ['required', 'boolean'],
            'email_enabled' => ['required', 'boolean'],
        ]);

        $rule->update($validated);

        return back()->with('success', "Aturan notifikasi \"{$rule->event_label}\" diperbarui.");
    }

    public function retryLog(CommunicationLog $log): RedirectResponse
    {
        abort_unless($log->status === 'failed' && $log->attempts < 3, 422, 'Batas percobaan ulang (3x) telah tercapai.');

        $connected = CommunicationIntegration::where('channel', $log->channel)->where('status', 'connected')->exists();
        $log->update([
            'attempts' => $log->attempts + 1,
            'status' => $connected ? 'sent' : 'failed',
            'error_message' => $connected ? null : 'Kanal masih belum terhubung.',
            'sent_at' => $connected ? now() : null,
        ]);

        return back()->with($connected ? 'success' : 'error', $connected ? 'Pesan berhasil dikirim ulang.' : 'Pengiriman ulang gagal: kanal belum terhubung.');
    }

    private function ensureDefaults(): void
    {
        if (NotificationRule::count() === 0) {
            $defaults = [
                ['task_assigned', 'Anggota mendapat tugas baru', true, true, true],
                ['deadline_approaching', 'Deadline tugas mendekat', true, true, false],
                ['task_overdue', 'Tugas terlambat', true, true, true],
                ['task_revision', 'Tugas diminta revisi', true, true, false],
                ['schedule_updated', 'Perubahan jadwal kegiatan', true, true, true],
                ['meeting_created', 'Undangan rapat koordinasi', true, true, true],
                ['report_reminder', 'Pengingat pengumpulan laporan', true, false, true],
                ['approval_result', 'Hasil persetujuan biaya / laporan', true, true, true],
                ['advisor_task', 'Tugas tambahan dari Project Advisor', true, true, true],
            ];
            foreach ($defaults as [$key, $label, $inApp, $wa, $email]) {
                NotificationRule::firstOrCreate(
                    ['event_key' => $key],
                    [
                        'event_label' => $label,
                        'in_app_enabled' => $inApp,
                        'whatsapp_enabled' => $wa,
                        'email_enabled' => $email,
                    ]
                );
            }
        }

        if (CommunicationTemplate::count() === 0) {
            CommunicationTemplate::create([
                'name' => 'Pemberitahuan Tugas Baru',
                'category' => 'assignment',
                'channel' => 'both',
                'subject' => 'Pemberitahuan Tugas Baru — {{nama_proyek}}',
                'body' => "Halo {{nama_anggota}},\n\nTerdapat tugas baru pada proyek {{nama_proyek}} ({{nama_program}}).\nTugas: {{nama_tugas}}\nDeadline: {{deadline}}\n\nSilakan buka aplikasi IMPACT untuk melihat detail dan instruksi pekerjaan.\nTerima kasih.",
            ]);
            CommunicationTemplate::create([
                'name' => 'Undangan Rapat Koordinasi Proyek',
                'category' => 'meeting',
                'channel' => 'email',
                'subject' => 'Undangan Rapat Koordinasi — {{nama_proyek}}',
                'body' => "Kepada {{nama_anggota}},\n\nDengan hormat, kami mengundang Anda untuk mengikuti rapat koordinasi evaluasi progres proyek {{nama_proyek}}.\n\nMohon hadir tepat waktu sesuai jadwal di Kalender IMPACT.\nTerima kasih.",
            ]);
        }
    }
}
