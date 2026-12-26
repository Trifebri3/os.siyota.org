<?php

namespace App\Domains\Auth\Notifications;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberInvitedNotification extends Notification
{
    public function __construct(public readonly Invitation $invitation) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $orgName = $this->invitation->organization?->name ?? 'YOTA Adiwidya Center';
        $roleLabel = RoleName::tryFrom($this->invitation->role_name)?->label() ?? $this->invitation->role_name;
        $project = $this->invitation->project;
        $acceptUrl = route('invitations.accept', ['token' => $this->invitation->token]);

        $mail = (new MailMessage)
            ->subject("Undangan Bergabung ke {$orgName} (YOTA OS)")
            ->greeting('Halo,')
            ->line("Anda diundang oleh tim **{$orgName}** untuk bergabung ke **YOTA OS** dengan peran **{$roleLabel}**.");

        if ($project) {
            $mail->line("Proyek terhubung: **{$project->code} — {$project->name}**.");
        }

        return $mail
            ->action('Terima Undangan & Masuk dengan Google', $acceptUrl)
            ->line('Undangan ini berlaku sampai **'.$this->invitation->expires_at->format('d M Y H:i').' WIB**.')
            ->line('Pastikan Anda masuk menggunakan akun Google dengan alamat email yang sama dengan email undangan ini.');
    }
}
