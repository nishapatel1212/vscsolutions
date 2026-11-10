<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Points at the portal's own reset-password route (not Laravel's default
 * /password/reset, which belongs to the staff `web` guard).
 */
class CustomerResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $token)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url(route('portal.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage())
            ->subject('Reset your ' . company('company_name') . ' portal password')
            ->line('You requested a password reset for your customer portal account.')
            ->action('Reset Password', $url)
            ->line('This link expires in 60 minutes. If you did not request this, no action is needed.');
    }
}
