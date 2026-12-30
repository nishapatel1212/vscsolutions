<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Shared secret the marketing site's server (e.g. MetForm on WordPress,
    // which can't call /api/leads directly from the browser) sends as the
    // X-Lead-Api-Key header on POST /api/leads/webhook. See
    // LeadWebhookController.
    'lead_webhook' => [
        'key' => env('LEAD_WEBHOOK_KEY'),
    ],

    // Email Marketing module (campaigns, subscribe/unsubscribe) — sends
    // through Brevo's HTTP API rather than the app's own SMTP mailer, since
    // Brevo's free plan quota/reputation is separate from transactional
    // mail. See App\Services\Marketing\BrevoMailer.
    'brevo' => [
        'api_key' => env('BREVO_API_KEY'),
        'from_address' => env('MAIL_MARKETING_FROM', 'info@latinelectrical.com.au'),
        'from_name' => env('MAIL_MARKETING_NAME', 'Latin Electrical'),
        'webhook_secret' => env('MARKETING_WEBHOOK_SECRET'),
    ],

];
