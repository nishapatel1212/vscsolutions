<?php

namespace App\Mail\Marketing;

use App\Models\MarketingContact;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmSubscriptionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MarketingContact $contact)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Please confirm you want to hear from ' . company('company_name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.marketing-confirm-subscription',
            with: [
                'contact' => $this->contact,
                'confirmUrl' => route('marketing.confirm', $this->contact->confirm_token),
            ],
        );
    }
}
