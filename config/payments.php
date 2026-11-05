<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment Gateway Driver
    |--------------------------------------------------------------------------
    |
    | Which payment gateway to use for the "Pay online" link on invoices.
    | Defaults to "manual", which shows the company's bank details instead
    | of a real online checkout — so the feature (invoice payment links,
    | payment tracking) works before a real gateway is configured. Switch
    | to 'stripe' once you have Stripe keys, and fill in the block below
    | via your .env file.
    |
    */

    'driver' => env('PAYMENTS_DRIVER', 'manual'),

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

];
