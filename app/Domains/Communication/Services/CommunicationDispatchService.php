<?php

namespace App\Domains\Communication\Services;

use App\Domains\Auth\Enums\MembershipStatus;
use App\Domains\Auth\Enums\RoleName;
use App\Domains\Communication\Models\BroadcastCampaign;
use App\Domains\Communication\Models\CommunicationIntegration;
use App\Domains\Communication\Models\CommunicationLog;
use App\Domains\Communication\Models\CommunicationTemplate;
use App\Domains\Program\Models\Program;
use App\Domains\Project\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CommunicationDispatchService
{
    /**
     * Resolve target recipients for a campaign within PO's project scope.
     *
     * @return Collection<int, User>
     */
    public function resolveRecipients(string $segment, ?int $projectId, ?int $programId): Collection
    {
        $query = User::query()->where('membership_status', MembershipStatus::Active->value);

        if ($segment === 'program_members' && $programId) {
            $query->where(function ($q) use ($programId) {
                $q->whereHas('roles')
                    ->whereIn('id', function ($sub) use ($programId) {
                        $sub->select('user_id')->from('program_members')->where('program_id', $programId);
                    })
                    ->orWhereIn('id', function ($sub) use ($programId) {
                        $sub->select('program_leader_id')->from('programs')->where('id', $programId)->whereNotNull('program_leader_id');
                    });
            });
        } elseif ($segment === 'project_leaders') {
            $query->role(RoleName::ProgramLeader->value);
        } elseif ($segment === 'volunteers') {
            $query->role(RoleName::Volunteer->value);
        } elseif ($projectId) {
            $query->where(function ($q) use ($projectId) {
                $q->whereIn('id', function ($sub) use ($projectId) {
                    $sub->select('user_id')->from('project_members')->where('project_id', $projectId);
                })
                    ->orWhereIn('id', function ($sub) use ($projectId) {
                        $sub->select('pm.user_id')
                            ->from('program_members as pm')
                            ->join('programs as pr', 'pr.id', '=', 'pm.program_id')
                            ->where('pr.project_id', $projectId);
                    })
                    ->orWhereIn('id', function ($sub) use ($projectId) {
                        $sub->select('program_leader_id')
                            ->from('programs')
                            ->where('project_id', $projectId)
                            ->whereNotNull('program_leader_id');
                    });
            });
        }

        return $query->orderBy('name')->get();
    }

    public function dispatchCampaign(BroadcastCampaign $campaign): int
    {
        $recipients = $this->resolveRecipients($campaign->segment, $campaign->project_id, $campaign->program_id);
        $project = $campaign->project_id ? Project::find($campaign->project_id) : null;
        $program = $campaign->program_id ? Program::find($campaign->program_id) : null;

        $waConnected = CommunicationIntegration::where('channel', 'whatsapp')->where('status', 'connected')->exists();
        $emailConnected = CommunicationIntegration::where('channel', 'email')->where('status', 'connected')->exists();

        $channels = match ($campaign->channel) {
            'whatsapp' => ['whatsapp'],
            'email' => ['email'],
            default => ['whatsapp', 'email'],
        };

        $campaign->update([
            'status' => 'processing',
            'recipients_count' => $recipients->count(),
        ]);

        $sentCount = 0;

        foreach ($recipients as $recipient) {
            $rendered = CommunicationTemplate::renderBody($campaign->message, [
                'nama_anggota' => $recipient->name,
                'nama_proyek' => $project?->name ?? 'Proyek Organisasi',
                'nama_program' => $program?->name ?? 'Semua Program',
                'nama_tugas' => $campaign->subject ?? 'Pengumuman Proyek',
                'deadline' => $campaign->scheduled_at?->format('d M Y H:i') ?? now()->format('d M Y'),
            ]);

            // Always guarantee In-App Notification fallback (base channel)
            DB::table('notifications')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => 'App\\Notifications\\ProjectBroadcastNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $recipient->id,
                'data' => json_encode([
                    'title' => $campaign->subject ?: 'Pengumuman Proyek',
                    'message' => $rendered,
                    'project_code' => $project?->code,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($channels as $ch) {
                if ($ch === 'whatsapp') {
                    $contact = $recipient->phone;
                    $canSend = $waConnected && ! empty($contact);
                    CommunicationLog::create([
                        'broadcast_campaign_id' => $campaign->id,
                        'project_id' => $campaign->project_id,
                        'recipient_user_id' => $recipient->id,
                        'recipient_contact' => $contact ?: 'Belum ada nomor WA',
                        'channel' => 'whatsapp',
                        'category' => 'broadcast',
                        'subject' => $campaign->subject,
                        'body_preview' => $rendered,
                        'status' => $canSend ? 'sent' : 'failed',
                        'attempts' => 1,
                        'error_message' => $canSend ? null : (! $waConnected ? 'Integrasi WhatsApp Business belum terhubung.' : 'Nomor WhatsApp anggota belum diisi.'),
                        'sent_at' => $canSend ? now() : null,
                        'sent_by' => $campaign->created_by,
                    ]);
                    if ($canSend) {
                        $sentCount++;
                    }
                }

                if ($ch === 'email') {
                    $contact = $recipient->email;
                    $status = 'sent';
                    $err = null;
                    if (! $emailConnected) {
                        $status = 'failed';
                        $err = 'Integrasi Email Organisasi belum diaktifkan.';
                    } else {
                        try {
                            Mail::raw($rendered, function ($m) use ($contact, $campaign) {
                                $m->to($contact)->subject($campaign->subject ?: 'Pemberitahuan Proyek IMPACT');
                            });
                        } catch (\Throwable $e) {
                            $status = 'failed';
                            $err = $e->getMessage();
                        }
                    }

                    CommunicationLog::create([
                        'broadcast_campaign_id' => $campaign->id,
                        'project_id' => $campaign->project_id,
                        'recipient_user_id' => $recipient->id,
                        'recipient_contact' => $contact,
                        'channel' => 'email',
                        'category' => 'broadcast',
                        'subject' => $campaign->subject,
                        'body_preview' => $rendered,
                        'status' => $status,
                        'attempts' => 1,
                        'error_message' => $err,
                        'sent_at' => $status === 'sent' ? now() : null,
                        'sent_by' => $campaign->created_by,
                    ]);
                    if ($status === 'sent') {
                        $sentCount++;
                    }
                }
            }
        }

        $campaign->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        return $sentCount;
    }

    public function dispatchDueScheduled(): int
    {
        $due = BroadcastCampaign::query()
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        $total = 0;
        foreach ($due as $campaign) {
            $total += $this->dispatchCampaign($campaign);
        }

        return $total;
    }
}
