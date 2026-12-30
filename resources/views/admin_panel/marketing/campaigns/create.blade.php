@extends('layouts.app')

@section('title', 'New Campaign')

@section('content_header')
<h1 class="page-title">New Campaign</h1>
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
        <form action="{{ route('marketing.campaigns.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Campaign name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email template <span class="text-danger">*</span></label>
                    <select name="email_template_id" class="form-control" required>
                        <option value="">-- Select --</option>
                        @foreach($templates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Segment (leave blank to send to every subscribed contact)</label>
                    <div class="d-flex gap-3 flex-wrap">
                        @foreach($tags as $tag)
                            <div class="form-check">
                                <input type="checkbox" name="tags[]" value="{{ $tag }}" class="form-check-input" id="tag-{{ $loop->index }}">
                                <label class="form-check-label" for="tag-{{ $loop->index }}">{{ $tag }}</label>
                            </div>
                        @endforeach
                        @if(empty($tags))
                            <span class="text-muted">No tags on any contact yet.</span>
                        @endif
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-gold mt-3"><i class="fas fa-save"></i> Create &amp; Continue</button>
            <a href="{{ route('marketing.campaigns.index') }}" class="btn btn-outline-secondary mt-3">Cancel</a>
        </form>
    </div>
</div>

@endsection
