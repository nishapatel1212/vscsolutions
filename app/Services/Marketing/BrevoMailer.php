<?php

namespace App\Services\Marketing;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around Brevo's transactional email API
 * (https://api.brevo.com/v3/smtp/email) — used for marketing sends instead
 * of Laravel's Mail facade because we need Brevo's own message id back per
 * recipient (MarketingSend::brevo_message_id) to correlate open/click/
 * bounce webhook events to a specific send row.
 */
class BrevoMailer
{
    /**
     * @return array{success: bool, message_id: ?string, error: ?string}
     */
    public function send(string $toEmail, ?string $toName, string $subject, string $htmlContent, array $headers = []): array
    {
        $apiKey = (string) config('services.brevo.api_key');

        if ($apiKey === '') {
            return ['success' => false, 'message_id' => null, 'error' => 'BREVO_API_KEY is not configured.'];
        }

        try {
            $response = Http::withHeaders([
                'api-key' => $apiKey,
                'accept' => 'application/json',
            ])->post('https://api.brevo.com/v3/smtp/email', [
                'sender' => [
                    'email' => config('services.brevo.from_address'),
                    'name' => config('services.brevo.from_name'),
                ],
                'to' => [array_filter(['email' => $toEmail, 'name' => $toName])],
                'subject' => $subject,
                'htmlContent' => $htmlContent,
                'headers' => $headers,
            ]);

            if ($response->failed()) {
                return ['success' => false, 'message_id' => null, 'error' => $response->status() . ' ' . $response->body()];
            }

            return ['success' => true, 'message_id' => $response->json('messageId'), 'error' => null];
        } catch (\Throwable $e) {
            Log::warning('Brevo send failed', ['to' => $toEmail, 'error' => $e->getMessage()]);

            return ['success' => false, 'message_id' => null, 'error' => $e->getMessage()];
        }
    }
}
