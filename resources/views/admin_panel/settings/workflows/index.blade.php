@extends('layouts.app')

@section('title', 'Workflows')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title page-title-sm">Workflows</h1>
        <p class="page-subtitle">Multi-step automated sequences — e.g. SMS now, then an email follow-up a few days later</p>
    </div>

    <a href="{{ route('settings.workflows.create') }}" class="btn btn-gold">
        <i class="fas fa-plus"></i>
        Add Workflow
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
    Workflows are checked every 15 minutes by the <code>workflows:process-due</code> scheduled command. A record only ever enters a given workflow once. If you enable a "Quote Sent" workflow, consider disabling the overlapping single-trigger "Quote Follow-up" automation rule so customers aren't messaged twice.
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table data-table data-table-striped w-100">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Trigger</th>
                    <th>Steps</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workflows as $workflow)
                    <tr>
                        <td><span class="quote-number">{{ $workflow->name }}</span></td>
                        <td>{{ str_replace('_', ' ', ucfirst($workflow->trigger_event)) }}</td>
                        <td>{{ $workflow->steps_count }} step{{ $workflow->steps_count === 1 ? '' : 's' }}</td>
                        <td>
                            <form action="{{ route('settings.workflows.toggle', $workflow->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $workflow->enabled ? 'btn-success' : 'btn-outline-secondary' }}">
                                    {{ $workflow->enabled ? 'Enabled' : 'Disabled' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('settings.workflows.edit', $workflow->id) }}" class="btn-icon btn-icon-edit" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('settings.workflows.destroy', $workflow->id) }}" method="POST" class="d-inline" data-confirm="Delete this workflow? Existing runs will be removed too.">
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
                        <td colspan="5" class="text-center text-muted">No workflows yet — add your first one.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
