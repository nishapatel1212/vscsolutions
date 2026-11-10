<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use App\Models\Quote;
use App\Models\SafetyCheckReport;
use App\Models\ServiceJob;
use App\Policies\QuotePolicy;
use App\Policies\SafetyCheckReportPolicy;
use App\Policies\ServiceJobPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Quote::class => QuotePolicy::class,
        ServiceJob::class => ServiceJobPolicy::class,
        SafetyCheckReport::class => SafetyCheckReportPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
