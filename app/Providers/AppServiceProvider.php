<?php

namespace App\Providers;

use App\Contracts\ChatBroadcaster;
use App\Contracts\PaymentGateway;
use App\Contracts\SmsDriver;
use App\Mail\Transport\HostingerMailTransport;
use App\Services\Chat\PollingBroadcaster;
use App\Services\Payments\ManualPaymentGateway;
use App\Services\Payments\StripePaymentGateway;
use App\Services\Sms\ClickSendSmsDriver;
use App\Services\Sms\LogSmsDriver;
use App\Services\Sms\MessageMediaSmsDriver;
use App\Services\Sms\TwilioSmsDriver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsDriver::class, function () {
            return match (config('sms.driver', 'log')) {
                'twilio' => new TwilioSmsDriver(),
                'clicksend' => new ClickSendSmsDriver(),
                'messagemedia' => new MessageMediaSmsDriver(),
                default => new LogSmsDriver(),
            };
        });

        $this->app->bind(PaymentGateway::class, function () {
            return match (config('payments.driver', 'manual')) {
                'stripe' => new StripePaymentGateway(),
                default => new ManualPaymentGateway(),
            };
        });

        $this->app->bind(ChatBroadcaster::class, function () {
            return match (config('chat.broadcaster', 'polling')) {
                default => new PollingBroadcaster(),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrapFive();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Mail::extend('hostinger', function () {
            return new HostingerMailTransport(
                config('mail.mailers.hostinger.token'),
                config('mail.mailers.hostinger.mailbox_resource_id'),
            );
        });
    }
}
