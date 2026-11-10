<?php

namespace App\Jobs;

use App\Contracts\SmsDriver;
use App\Models\SmsSend;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Queued SMS send — the sms_sends row is created with status='queued'
 * before dispatch, then updated to 'sent'/'failed' here once the driver
 * actually runs. Retries 3 times with increasing backoff before the
 * sms_sends row is marked failed for good.
 */
class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly string $toPhone,
        private readonly string $message,
        private readonly ?int $smsSendId = null,
    ) {
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(SmsDriver $smsDriver): void
    {
        $result = $smsDriver->send($this->toPhone, $this->message);

        $smsSend = $this->smsSendId ? SmsSend::find($this->smsSendId) : null;

        if ($result['status'] === 'failed') {
            // Let the queue worker retry — only give up and record 'failed'
            // once this was the last attempt (see failed()).
            if ($this->attempts() < $this->tries) {
                throw new \RuntimeException($result['error'] ?? 'SMS driver reported failure.');
            }

            $smsSend?->update(['status' => 'failed', 'error' => $result['error']]);

            return;
        }

        $smsSend?->update(['status' => $result['status'], 'error' => $result['error']]);
    }

    public function failed(Throwable $exception): void
    {
        if ($this->smsSendId) {
            SmsSend::whereKey($this->smsSendId)->update([
                'status' => 'failed',
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
