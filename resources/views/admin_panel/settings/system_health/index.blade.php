@extends('layouts.app')

@section('title', 'System Health')

@section('content_header')
<div>
    <h1 class="page-title">System Health</h1>
    <p class="page-subtitle">Scheduler, queue, backups, and environment status — read-only, change values in <code>.env</code></p>
</div>
@endsection

@section('content')

@if($debugMisconfigured)
    <div class="alert-soft alert-danger mb-4">
        <i class="fas fa-exclamation-triangle"></i>
        <strong>APP_DEBUG is true outside a local/testing environment.</strong> This leaks stack traces, env values, and query details to anyone who triggers an error. Set <code>APP_DEBUG=false</code> in production immediately.
    </div>
@endif

<div class="row g-4">

    <div class="col-md-6">
        <div class="panel h-100">
            <div class="p-4">
                <h5 class="mb-3" style="color:var(--latin-navy-deep);">Scheduler</h5>
                @if($schedulerStale)
                    <span class="status-badge status-overdue">Stale / not running</span>
                @else
                    <span class="status-badge status-paid">Running</span>
                @endif
                <p class="text-muted mt-2 mb-0" style="font-size:13px;">
                    Last heartbeat:
                    @if($heartbeat)
                        {{ $heartbeat->format('d/m/Y H:i:s') }} ({{ $heartbeat->diffForHumans() }})
                    @else
                        never recorded
                    @endif
                    — a heartbeat older than {{ \App\Http\Controllers\SystemHealthController::HEARTBEAT_STALE_AFTER_MINUTES }} minutes means the server's cron isn't calling <code>php artisan schedule:run</code>.
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel h-100">
            <div class="p-4">
                <h5 class="mb-3" style="color:var(--latin-navy-deep);">Queue</h5>
                <p class="mb-1">Connection: <strong>{{ $queueConnection }}</strong></p>
                <p class="mb-1">Backlog: <strong>{{ $queueBacklog }}</strong> job(s) waiting</p>
                <p class="mb-0">
                    Failed:
                    @if($failedJobs > 0)
                        <span class="status-badge status-overdue">{{ $failedJobs }}</span>
                    @else
                        <span class="status-badge status-paid">0</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel h-100">
            <div class="p-4">
                <h5 class="mb-3" style="color:var(--latin-navy-deep);">Backups</h5>
                <p class="mb-0">
                    Last successful backup:
                    @if($lastBackup)
                        <strong>{{ $lastBackup->format('d/m/Y H:i:s') }}</strong> ({{ $lastBackup->diffForHumans() }})
                    @else
                        <span class="status-badge status-overdue">None recorded yet</span>
                    @endif
                </p>
                <p class="text-muted mt-2 mb-0" style="font-size:13px;">Scheduled daily at 2:00am (<code>backup:run --only-db</code>), retention 7 daily + 4 weekly (<code>backup:clean</code> at 2:30am). See DEPLOYMENT.md for the restore procedure.</p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel h-100">
            <div class="p-4">
                <h5 class="mb-3" style="color:var(--latin-navy-deep);">Active Drivers &amp; Environment</h5>
                <p class="mb-1">SMS driver: <strong>{{ $smsDriver }}</strong></p>
                <p class="mb-1">Payments driver: <strong>{{ $paymentsDriver }}</strong></p>
                <p class="mb-1">Mail mailer: <strong>{{ $mailMailer }}</strong></p>
                <p class="mb-1">APP_ENV: <strong>{{ $appEnv }}</strong></p>
                <p class="mb-0">
                    APP_DEBUG:
                    @if($appDebug)
                        <span class="status-badge {{ $debugMisconfigured ? 'status-overdue' : 'status-paid' }}">true</span>
                    @else
                        <span class="status-badge status-paid">false</span>
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel h-100">
            <div class="p-4">
                <h5 class="mb-3" style="color:var(--latin-navy-deep);">Job Classification</h5>
                <p class="mb-1">
                    shell_exec available:
                    @if($shellExecAvailable)
                        <span class="status-badge status-paid">Yes</span>
                    @else
                        <span class="status-badge status-overdue">No</span>
                    @endif
                </p>
                <p class="mb-1">Python sidecar enabled: <strong>{{ $pythonSidecarEnabled ? 'Yes' : 'No' }}</strong></p>
                <p class="mb-0">Active classifier: <strong>{{ $activeJobClassifier }}</strong></p>
                <p class="text-muted mt-2 mb-0" style="font-size:13px;">
                    When shell_exec is unavailable or the Python sidecar is disabled, leads are classified using the PHP keyword classifier (<code>job_type_keywords</code> table) instead of <code>job_classifier.py</code>. Classification failures never block lead creation.
                </p>
            </div>
        </div>
    </div>

</div>

@endsection
