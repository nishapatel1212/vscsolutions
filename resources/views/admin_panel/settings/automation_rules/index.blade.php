@extends('layouts.app')

@section('title', 'Automation Rules')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title page-title-sm">Automation Rules</h1>
        <p class="page-subtitle">Automatically send job reminders, quote follow-ups, and invoice due reminders</p>
    </div>

    <a href="{{ route('settings.automation-rules.create') }}" class="btn btn-gold">
        <i class="fas fa-plus"></i>
        Add Rule
    </a>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">
        <i class="fas fa-check-circle"></i>
        {{ session('success') }}
    </div>
@endif

<div class="alert-soft alert-warning mb-3">
    <i class="fas fa-triangle-exclamation"></i>
    Rules are checked every 15 minutes by the <code>notifications:send-due</code> scheduled command and only send between 8am&ndash;8pm (Australia/Melbourne). Each rule only ever sends once per record.
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table data-table data-table-striped w-100">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Trigger</th>
                    <th>Channel</th>
                    <th>Template</th>
                    <th>Timing</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rules as $rule)
                    <tr>
                        <td><span class="quote-number">{{ $rule->name }}</span></td>
                        <td>{{ str_replace('_', ' ', ucfirst($rule->trigger_type)) }}</td>
                        <td>{{ strtoupper($rule->channel) }}</td>
                        <td>{{ $rule->template()?->name ?? '—' }}</td>
                        <td>{{ $rule->offsetForHumans() }}</td>
                        <td>
                            <form action="{{ route('settings.automation-rules.toggle', $rule->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $rule->enabled ? 'btn-success' : 'btn-outline-secondary' }}">
                                    {{ $rule->enabled ? 'Enabled' : 'Disabled' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('settings.automation-rules.edit', $rule->id) }}" class="btn-icon btn-icon-edit" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('settings.automation-rules.destroy', $rule->id) }}" method="POST" class="d-inline" data-confirm="Delete this automation rule?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-icon" title="Delete" style="border:none;background:none;color:var(--danger);">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">No automation rules yet — add your first one.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
