<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Not ShouldQueue — callers wrap this in App\Jobs\SendQueuedEmailJob for
 * queueing instead (gives us a single place to update email_sends' status
 * after the real send, and avoids this Mailable re-queueing itself forever
 * if sent via Mail::send() from inside an already-queued job).
 */
class MarketingEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $emailSubject;
    public string $bodyHtml;

    public function __construct(string $subject, string $bodyHtml)
    {
        $this->emailSubject = $subject;
        $this->bodyHtml = $bodyHtml;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.marketing',
            with: ['bodyHtml' => $this->bodyHtml],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
