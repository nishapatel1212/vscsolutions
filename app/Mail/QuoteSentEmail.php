<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent via QuoteController::send() when a draft quote is sent to the
 * customer — reuses the marketing email shell, attaches the already-
 * rendered quote PDF. Not ShouldQueue — wrapped in App\Jobs\SendQueuedEmailJob
 * by the caller instead (see MarketingEmail for why).
 */
class QuoteSentEmail extends Mailable
{
    use Queueable, SerializesModels;

    public Quote $quote;
    public string $pdfContent;

    public function __construct(Quote $quote, string $pdfContent)
    {
        $this->quote = $quote;
        $this->pdfContent = $pdfContent;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your quote ' . $this->quote->quote_number . ' from ' . company('company_name'),
        );
    }

    public function content(): Content
    {
        $bodyHtml = '<p>Hi ' . e($this->quote->customer_name) . ',</p>'
            . '<p>Please find attached quote <strong>' . e($this->quote->quote_number) . '</strong> from ' . e(company('company_name')) . '.</p>'
            . '<p>Let us know if you have any questions.</p>';

        return new Content(
            view: 'emails.marketing',
            with: ['bodyHtml' => $bodyHtml],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdfContent, 'Quote-' . $this->quote->quote_number . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
