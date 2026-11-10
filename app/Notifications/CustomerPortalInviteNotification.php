<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * "Invite to portal" — a signed link (30 days, same expiry precedent as the
 * Stripe pay-online link) distinct from the password-reset broker: this is
 * first-time setup, not a forgotten-password flow. Visiting it and setting
 * a password also marks the email verified, since receiving/clicking the
 * invite email is itself proof of ownership.
 */
class CustomerPortalInviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute(
            'portal.invite.show',
            now()->addDays(30),
            ['customer' => $notifiable->getKey()]
        );

        return (new MailMessage())
            ->subject('You\'re invited to the ' . company('company_name') . ' customer portal')
            ->line('You can now view your quotes, invoices, jobs, and safety check reports online.')
            ->action('Set Up Your Account', $url)
            ->line('This invite link expires in 30 days.');
    }
}
