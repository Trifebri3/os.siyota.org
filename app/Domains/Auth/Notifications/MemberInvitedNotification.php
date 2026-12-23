<?php

namespace App\Domains\Auth\Notifications;

use App\Domains\Auth\Enums\RoleName;
use App\Domains\Auth\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MemberInvitedNotification extends Notification implements ShouldQueue
{
    use Queueable;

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
        $roleLabel = RoleName::tryFrom($this->invitation->role_name)?->label() ?? $this->invitation->role_name;
        $acceptUrl = route('invitations.accept', ['token' => $this->invitation->token]);

        return (new MailMessage)
            ->subject('You are invited to join '.$this->invitation->organization->name)
            ->greeting('Hello,')
            ->line("You have been invited to join **{$this->invitation->organization->name}** as **{$roleLabel}**.")
            ->action('Accept Invitation with Google', $acceptUrl)
            ->line('This invitation expires on '.$this->invitation->expires_at->format('d M Y H:i').'.')
            ->line('Please sign in using the exact Google account associated with this email address.');
    }
}
