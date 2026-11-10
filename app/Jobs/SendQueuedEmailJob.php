<?php

namespace App\Jobs;

use App\Models\EmailSend;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Queued wrapper around any Mailable — the email_sends row is created with
 * status='queued' before dispatch, then updated to 'sent'/'failed' here
 * once the mailable actually goes out. Retries 3 times with increasing
 * backoff before the email_sends row is marked failed for good.
 */
class SendQueuedEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly Mailable $mailable,
        private readonly string $toAddress,
        private readonly ?int $emailSendId = null,
    ) {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        Mail::to($this->toAddress)->send($this->mailable);

        if ($this->emailSendId) {
            EmailSend::whereKey($this->emailSendId)->update(['status' => 'sent']);
        }
    }

    public function failed(Throwable $exception): void
    {
        if ($this->emailSendId) {
            EmailSend::whereKey($this->emailSendId)->update([
                'status' => 'failed',
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
