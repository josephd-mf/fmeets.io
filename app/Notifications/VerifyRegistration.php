<?php

namespace App\Notifications;

use App\Models\PendingRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class VerifyRegistration extends Notification
{
    use Queueable;

    public function __construct(private PendingRegistration $registration) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute('registration.verify', $this->registration->expires_at, [
            'registration' => $this->registration->id,
        ]);

        return (new MailMessage)
            ->subject('Verify your Furmeets.io account')
            ->line('Confirm your email address to complete your registration.')
            ->action('Verify email', $url)
            ->line('This link expires in one hour. If you did not request it, you can ignore this email.');
    }
}
