<?php

namespace App\Domains\Ai\Services;

use App\Domains\Ai\Models\AiActionProposal;
use App\Domains\Ai\Models\LinkedinContentDraft;
use App\Domains\Ai\Models\UserAiSetting;
use App\Domains\Calendar\Models\Event;
use App\Domains\Governance\Services\AuditLogService;
use App\Domains\Project\Models\Project;
use App\Domains\Reporting\Models\Logbook;
use App\Domains\Task\Enums\TaskStatus;
use App\Domains\Task\Models\PersonalNote;
use App\Domains\Task\Models\PersonalTodo;
use App\Domains\Task\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PersonalAiOrchestratorService
{
    public function __construct(private readonly AuditLogService $auditLog) {}

    /**
     * Analyze natural Indonesian text or voice command and optionally auto-execute
     * into Personal To-Do, Calendar Event, Logbook, Personal Note, Task, and LinkedIn Draft.
     *
     * @return array{
     *   summary: string,
     *   executed: list<array{type: string, label: string, detail: string, url: string}>,
     *   proposals: list<AiActionProposal>
     * }
     */
    public function analyzeAndPropose(
        User $user,
        UserAiSetting $setting,
        string $input,
        string $inputMode = 'text',
        ?Project $project = null,
        bool $autoExecute = false,
    ): array {
        $parsed = $this->callPerUserGemini($user, $setting, $input, $project)
            ?? $this->fallbackStructuredAnalysis($input, $project);

        $setting->increment('requests_count');
        $setting->update(['last_used_at' => now()]);

        $proposals = [];
        $executed = [];
        $summary = (string) ($parsed['summary'] ?? 'Analisis selesai.');
        $shouldAuto = $autoExecute || $setting->auto_execute_low_risk;

        $mappingTypes = [
            'personal_todo',
            'calendar_event',
            'logbook',
            'personal_note',
            'task',
            'linkedin_draft',
        ];

        foreach ($mappingTypes as $type) {
            if (empty($parsed[$type]) || ! is_array($parsed[$type])) {
                continue;
            }

            $proposal = AiActionProposal::create([
                'user_id' => $user->id,
                'project_id' => $project?->id,
                'input_mode' => $inputMode,
                'user_input' => $input,
                'ai_summary' => $summary,
                'proposal_type' => $type,
                'payload' => $parsed[$type],
                'status' => 'pending',
            ]);

            $isSafeAuto = in_array($type, ['personal_todo', 'calendar_event', 'logbook', 'personal_note', 'linkedin_draft'], true)
                || ($type === 'task' && $user->can('tasks.create'));

            if ($shouldAuto && $isSafeAuto) {
                $res = $this->executeProposalWithMeta($user, $proposal);
                if ($res['ok']) {
                    $executed[] = $res;
                }
            }

            $proposals[] = $proposal->fresh();
        }

        return [
            'summary' => $summary,
            'executed' => $executed,
            'proposals' => $proposals,
        ];
    }

    public function executeProposal(User $user, AiActionProposal $proposal): string
    {
        return $this->executeProposalWithMeta($user, $proposal)['detail'];
    }

    /**
     * @return array{ok: bool, type: string, label: string, detail: string, url: string}
     */
    public function executeProposalWithMeta(User $user, AiActionProposal $proposal): array
    {
        abort_unless($proposal->user_id === $user->id, 403);

        $payload = $proposal->payload ?? [];
        $ok = true;
        $url = '/personal';
        $label = 'Tindakan AI';
        $note = 'Berhasil dijalankan.';

        if ($proposal->proposal_type === 'personal_todo') {
            $todo = PersonalTodo::create([
                'user_id' => $user->id,
                'title' => (string) ($payload['title'] ?? Str::limit($proposal->user_input, 100)),
                'notes' => (string) ($payload['notes'] ?? $proposal->user_input),
                'category' => in_array($payload['category'] ?? 'pribadi', ['pribadi', 'pekerjaan', 'belajar', 'lainnya'], true)
                    ? $payload['category']
                    : 'pribadi',
                'priority' => in_array($payload['priority'] ?? 'medium', ['low', 'medium', 'high'], true)
                    ? $payload['priority']
                    : 'medium',
                'due_date' => ! empty($payload['due_date']) ? Carbon::parse($payload['due_date']) : null,
                'is_completed' => false,
            ]);
            $label = 'To-Do List Pribadi';
            $note = "Masuk ke To-Do List: \"{$todo->title}\"";
            $url = '/personal';
        } elseif ($proposal->proposal_type === 'personal_note') {
            $noteRec = PersonalNote::create([
                'user_id' => $user->id,
                'title' => (string) ($payload['title'] ?? 'Catatan Virtual Asisten'),
                'content' => (string) ($payload['content'] ?? $proposal->user_input),
                'color' => 'mint',
                'is_pinned' => false,
            ]);
            $label = 'Catatan Pribadi';
            $note = "Tersimpan di Catatan Pribadi: \"{$noteRec->title}\"";
            $url = '/personal';
        } elseif ($proposal->proposal_type === 'calendar_event') {
            $startsAt = ! empty($payload['starts_at'])
                ? Carbon::parse($payload['starts_at'])
                : now()->addDay()->setTime(10, 0);
            $endsAt = ! empty($payload['ends_at'])
                ? Carbon::parse($payload['ends_at'])
                : $startsAt->copy()->addHour();

            if ($user->can('events.create')) {
                $event = Event::create([
                    'project_id' => $proposal->project_id ?? Project::value('id'),
                    'category' => 'general_team_meeting',
                    'title' => (string) ($payload['title'] ?? 'Rapat / Agenda'),
                    'description' => (string) ($payload['description'] ?? $proposal->user_input),
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'location' => (string) ($payload['location'] ?? 'Online / Menyesuaikan'),
                    'organizer_id' => $user->id,
                    'attendance_required' => false,
                ]);
                $label = 'Kalender & Agenda';
                $note = "Dijadwalkan di Kalender: \"{$event->title}\" ({$startsAt->format('d M Y H:i')})";
                $url = '/calendar';
            } else {
                // Volunteer without events.create gets it saved into their personal To-Do schedule cleanly!
                $todo = PersonalTodo::create([
                    'user_id' => $user->id,
                    'title' => 'Agenda: '.(string) ($payload['title'] ?? Str::limit($proposal->user_input, 90)),
                    'notes' => (string) ($payload['description'] ?? $proposal->user_input),
                    'category' => 'pekerjaan',
                    'priority' => 'high',
                    'due_date' => $startsAt,
                    'is_completed' => false,
                ]);
                $label = 'Agenda Pribadi (To-Do)';
                $note = "Dijadwalkan di Ruang Pribadi: \"{$todo->title}\" ({$startsAt->format('d M Y H:i')})";
                $url = '/personal';
            }
        } elseif ($proposal->proposal_type === 'logbook') {
            $project = $proposal->project_id ? Project::find($proposal->project_id) : Project::first();
            if (! $project) {
                $ok = false;
                $note = 'Belum ada proyek aktif untuk menyimpan logbook.';
            } else {
                $log = Logbook::create([
                    'user_id' => $user->id,
                    'project_id' => $project->id,
                    'entry_date' => now()->toDateString(),
                    'activity_title' => (string) ($payload['activity_title'] ?? Str::limit($proposal->user_input, 90)),
                    'work_description' => (string) ($payload['work_description'] ?? $proposal->user_input),
                    'result' => (string) ($payload['result'] ?? 'Hasil kegiatan dicatat otomatis oleh Virtual Asisten IMPACT.'),
                    'challenges' => (string) ($payload['challenges'] ?? ''),
                    'next_action' => (string) ($payload['next_action'] ?? ''),
                    'time_spent_minutes' => (int) ($payload['time_spent_minutes'] ?? 60),
                    'status' => 'submitted',
                ]);
                $label = 'Logbook Harian';
                $note = "Hasil kegiatan masuk ke Logbook ({$project->code}): \"{$log->activity_title}\"";
                $url = '/logbooks';
            }
        } elseif ($proposal->proposal_type === 'task') {
            if (! $user->can('tasks.create')) {
                $ok = false;
                $note = 'Role Anda tidak memiliki izin membuat tugas tim; gunakan To-Do Pribadi.';
            } else {
                $task = Task::create([
                    'project_id' => $proposal->project_id,
                    'scope' => $proposal->project_id ? 'project' : 'individual',
                    'title' => (string) ($payload['title'] ?? 'Tindak Lanjut AI Assistant'),
                    'description' => (string) ($payload['description'] ?? $proposal->user_input),
                    'priority' => in_array($payload['priority'] ?? 'medium', ['low', 'medium', 'high', 'urgent'], true)
                        ? $payload['priority']
                        : 'medium',
                    'status' => TaskStatus::Todo,
                    'deadline' => ! empty($payload['deadline']) ? $payload['deadline'] : now()->addDay(),
                    'created_by' => $user->id,
                    'reviewer_id' => $user->id,
                ]);
                $task->assignees()->syncWithoutDetaching([$user->id]);
                $label = 'Tugas Proyek';
                $note = "Tugas baru dibuat: \"{$task->title}\"";
                $url = '/tasks';
            }
        } elseif ($proposal->proposal_type === 'linkedin_draft') {
            LinkedinContentDraft::create([
                'user_id' => $user->id,
                'project_id' => $proposal->project_id,
                'source_type' => 'ai_workspace',
                'title' => (string) ($payload['title'] ?? 'Refleksi Aktivitas Proyek'),
                'caption' => (string) ($payload['caption'] ?? $proposal->user_input),
                'status' => 'draft',
            ]);
            $label = 'Draft LinkedIn';
            $note = 'Draft konten LinkedIn siap ditinjau di Content Planner.';
            $url = '/ai-workspace';
        }

        $proposal->update([
            'status' => $ok ? 'executed' : 'failed',
            'execution_note' => $note,
            'executed_at' => $ok ? now() : null,
        ]);

        if ($ok) {
            $this->auditLog->record(
                action: 'ai.proposal_executed',
                actor: $user,
                subject: $proposal,
                description: "Virtual Asisten menjalankan {$proposal->proposal_type}: {$note}",
            );
        }

        return [
            'ok' => $ok,
            'type' => $proposal->proposal_type,
            'label' => $label,
            'detail' => $note,
            'url' => $url,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function callPerUserGemini(User $user, UserAiSetting $setting, string $input, ?Project $project): ?array
    {
        $apiKey = $setting->encrypted_api_key;
        if (empty($apiKey)) {
            return null;
        }

        $model = $setting->model ?: 'gemini-2.5-flash';
        $nowStr = now()->format('Y-m-d H:i:s');
        $projectCtx = $project ? "{$project->code} - {$project->name}" : 'Aktivitas Umum';

        $systemPrompt = trim(
            "Anda adalah Virtual Asisten pintar di aplikasi IMPACT. Sekarang tanggal/waktu: {$nowStr}. Proyek: {$projectCtx}.\n".
            "Analisa kalimat pengguna dan petakan HANYA ke key yang relevan (isi null jika tidak relevan). Kembalikan JSON VALID saja:\n".
            '{"summary":"ringkasan singkat apa yang dipahami",'.
            '"personal_todo":{"title":"...","notes":"...","category":"pribadi|pekerjaan|belajar|lainnya","priority":"low|medium|high","due_date":"YYYY-MM-DD HH:MM:SS"}|null,'.
            '"calendar_event":{"title":"...","description":"...","starts_at":"YYYY-MM-DD HH:MM:SS","ends_at":"YYYY-MM-DD HH:MM:SS","location":"..."}|null,'.
            '"logbook":{"activity_title":"...","work_description":"...","result":"...","challenges":"...","next_action":"...","time_spent_minutes":60}|null,'.
            '"personal_note":{"title":"...","content":"..."}|null,'.
            '"task":{"title":"...","description":"...","priority":"low|medium|high","deadline":"YYYY-MM-DD HH:MM:SS"}|null,'.
            '"linkedin_draft":{"title":"...","caption":"..."}|null}'
        );

        try {
            $response = Http::timeout(20)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => "{$systemPrompt}\n\nPerintah pengguna:\n{$input}"]],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0.3,
                    ],
                ]
            );

            if (! $response->successful()) {
                return null;
            }

            $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
            $decoded = is_string($text) ? json_decode($text, true) : null;

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Smart Bahasa Indonesia intent classifier & structured extractor so Virtual Assistant
     * automatically routes ngopi/to-do, rapat/meeting, hasil kegiatan, and catatan even without an external API key!
     *
     * @return array<string, mixed>
     */
    private function fallbackStructuredAnalysis(string $input, ?Project $project): array
    {
        $clean = trim($input);
        $lower = Str::lower($clean);
        $firstSentence = Str::limit(preg_split('/[.!?\n]/', $clean)[0] ?: $clean, 85);
        $projectName = $project?->name ?? 'Proyek IMPACT';

        $targetTime = $this->extractDateTime($lower);

        $isMeeting = Str::contains($lower, ['rapat', 'meeting', 'zoom', 'google meet', 'briefing', 'agenda', 'koordinasi', 'diskusi', 'pertemuan']);
        $isTodo = Str::contains($lower, ['ngopi', 'todo', 'to do', 'to-do', 'ingatkan', 'beli', 'janji', 'jangan lupa', 'kerjakan', 'siapkan', 'bayar', 'kirim']);
        $isActivityResult = Str::contains($lower, ['hasil kegiatan', 'hasilnya', 'selesai kegiatan', 'sudah dilaksanakan', 'laporan kegiatan', 'kegiatan hari ini', 'logbook', 'distribusi', 'monitoring', 'evaluasi lapangan', 'sudah melakukan']);
        $isNote = Str::contains($lower, ['catat', 'ide', 'catatan', 'refleksi']);

        // Default fallback if none of the specific keywords matched: treat as Personal To-Do
        if (! $isMeeting && ! $isTodo && ! $isActivityResult && ! $isNote) {
            $isTodo = true;
        }

        $result = [
            'summary' => 'Virtual Asisten telah menganalisis perintah Anda dan menginput data ke modul yang sesuai.',
            'personal_todo' => null,
            'calendar_event' => null,
            'logbook' => null,
            'personal_note' => null,
            'task' => null,
            'linkedin_draft' => null,
        ];

        if ($isTodo) {
            $result['personal_todo'] = [
                'title' => $firstSentence,
                'notes' => $clean,
                'category' => Str::contains($lower, ['ngopi', 'pribadi', 'keluarga', 'olahraga']) ? 'pribadi' : 'pekerjaan',
                'priority' => Str::contains($lower, ['penting', 'segera', 'urgent', 'besok']) ? 'high' : 'medium',
                'due_date' => $targetTime->format('Y-m-d H:i:s'),
            ];
        }

        if ($isMeeting) {
            $result['calendar_event'] = [
                'title' => $firstSentence,
                'description' => $clean,
                'starts_at' => $targetTime->format('Y-m-d H:i:s'),
                'ends_at' => $targetTime->copy()->addHour()->format('Y-m-d H:i:s'),
                'location' => Str::contains($lower, ['meet', 'zoom', 'online']) ? 'Online Meeting' : 'Lokasi Menyesuaikan',
            ];
        }

        if ($isActivityResult) {
            $result['logbook'] = [
                'activity_title' => $firstSentence,
                'work_description' => $clean,
                'result' => $clean,
                'challenges' => Str::contains($lower, ['kendala', 'hujan', 'terlambat', 'masalah', 'rusak', 'kalibrasi'])
                    ? 'Terdapat kendala lapangan yang dicatat dalam laporan suara/teks.'
                    : '',
                'next_action' => 'Lanjutkan tindak lanjut sesuai hasil evaluasi kegiatan.',
                'time_spent_minutes' => 90,
            ];
            $result['linkedin_draft'] = [
                'title' => "Cerita Hasil Kegiatan — {$projectName}",
                'caption' => "Alhamdulillah, satu langkah lagi tercapai bersama tim di {$projectName}.\n\n".
                    "{$clean}\n\n".
                    "Terima kasih untuk kolaborasi seluruh rekan tim dan masyarakat setempat.\n\n#SocialImpact #IMPACT",
            ];
        }

        if ($isNote && ! $isActivityResult) {
            $result['personal_note'] = [
                'title' => $firstSentence,
                'content' => $clean,
            ];
        }

        return $result;
    }

    private function extractDateTime(string $lower): Carbon
    {
        $dt = now();
        if (Str::contains($lower, ['besok', 'tomorrow'])) {
            $dt = $dt->addDay();
        } elseif (Str::contains($lower, ['lusa'])) {
            $dt = $dt->addDays(2);
        }

        if (preg_match('/jam\s*(\d{1,2})(?:[:.](\d{2}))?/', $lower, $m)) {
            $hour = min(23, (int) $m[1]);
            $minute = isset($m[2]) ? min(59, (int) $m[2]) : 0;
            if (Str::contains($lower, ['sore', 'malam']) && $hour < 12) {
                $hour += 12;
            }
            $dt->setTime($hour, $minute, 0);
        } else {
            $dt->setTime(10, 0, 0);
        }

        return $dt;
    }
}
