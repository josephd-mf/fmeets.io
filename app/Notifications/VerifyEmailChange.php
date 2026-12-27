<?php

namespace App\Notifications;

use App\Models\PendingEmailChange;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyEmailChange extends Notification
{
    public function __construct(private PendingEmailChange $change) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verify your new Furmeets.io email')
            ->line('Confirm this email address to update your account. You must be signed in to the account that requested the change.')
            ->action('Verify email', URL::temporarySignedRoute('account.email.verify', $this->change->expires_at, [
                'change' => $this->change->id,
            ]))
            ->line('This link expires in one hour. If you did not request it, ignore this email.');
    }
}
