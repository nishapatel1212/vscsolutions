@extends('layouts.app')

@section('title', 'Map Columns')

@section('content_header')
<h1 class="page-title">Map CSV Columns</h1>
@endsection

@section('content')

@if($errors->any())
    <div class="alert-soft alert-danger mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="panel">
    <div class="p-4">
        <form action="{{ route('marketing.contacts.importCsv') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Email column <span class="text-danger">*</span></label>
                    <select name="email_column" class="form-control" required>
                        @foreach($headers as $header)
                            <option value="{{ $header }}" {{ strtolower($header) == 'email' ? 'selected' : '' }}>{{ $header }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">First name column</label>
                    <select name="first_name_column" class="form-control">
                        <option value="">-- None --</option>
                        @foreach($headers as $header)
                            <option value="{{ $header }}">{{ $header }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Company name column</label>
                    <select name="company_name_column" class="form-control">
                        <option value="">-- None --</option>
                        @foreach($headers as $header)
                            <option value="{{ $header }}">{{ $header }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone column</label>
                    <select name="phone_column" class="form-control">
                        <option value="">-- None --</option>
                        @foreach($headers as $header)
                            <option value="{{ $header }}">{{ $header }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Consent type for every row in this file <span class="text-danger">*</span></label>
                    <select name="consent_type" class="form-control" required>
                        <option value="express">Express (opted in directly)</option>
                        <option value="inferred_relationship">Inferred — existing relationship</option>
                        <option value="inferred_published">Inferred — publicly published contact</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Consent source for every row in this file <span class="text-danger">*</span></label>
                    <input type="text" name="consent_source" class="form-control" placeholder="e.g. Trade show sign-up sheet, March 2026" required>
                </div>
            </div>

            <p class="text-muted mt-3" style="font-size:13px;">Duplicate emails (already a contact) and already-unsubscribed emails are skipped automatically.</p>

            <button type="submit" class="btn btn-gold">Import</button>
            <a href="{{ route('marketing.contacts.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </form>
    </div>
</div>

@endsection
