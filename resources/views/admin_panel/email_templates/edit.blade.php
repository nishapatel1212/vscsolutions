@extends('layouts.app')

@section('title', 'Edit Email Template')

@section('content_header')
<div>
    <h1 class="page-title">Edit Email Template</h1>
</div>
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

<form action="{{ route('email-templates.update', $template->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="panel mb-4">
        <div class="panel-header">
            <h5><i class="fas fa-envelope-open-text me-2"></i> Template Details</h5>
        </div>

        <div class="p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Template Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $template->name) }}" required>
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Email Subject <span class="text-danger">*</span></label>
                    <input type="text" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject', $template->subject) }}" required>
                    @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-12">
                    <label class="form-label">Body <span class="text-danger">*</span></label>
                    <textarea name="body" id="templateBody" class="form-control @error('body') is-invalid @enderror" rows="12">{{ old('body', $template->body) }}</textarea>
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i>
                        Insert a field from the "Insert field" toolbar button, or type it directly: @{{first_name}}, @{{company_name}}, @{{email}}, @{{unsubscribe_url}}.
                        @{{name}} still works too (same as @{{first_name}}). If a contact has no first name, @{{first_name}} shows "there".
                    </small>
                    @error('body') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mb-5">
        <button type="button" class="btn btn-outline-secondary btn-lg" id="previewBtn"><i class="fas fa-eye"></i> Preview</button>
        <button type="button" class="btn btn-outline-secondary btn-lg" id="sendTestBtn"><i class="fas fa-paper-plane"></i> Send test email</button>
        <button type="submit" class="btn btn-gold btn-lg">
            <i class="fas fa-save"></i> Save Template
        </button>
        <a href="{{ route('email-templates.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
    </div>
</form>

@include('admin_panel.email_templates._editor-modals')

@endsection

@push('scripts')
<script src="{{ asset('vendor/tinymce/tinymce.min.js') }}"></script>
<script>
    window.emailTemplateTinymceBaseUrl = "{{ asset('vendor/tinymce') }}";
    window.emailTemplatePresets = {};
    window.emailTemplateUploadImageUrl = "{{ route('email-templates.uploadImage') }}";
    window.emailTemplatePreviewUrl = "{{ route('email-templates.preview') }}";
    window.emailTemplateSendTestUrl = "{{ route('email-templates.sendTest') }}";
</script>
<script src="{{ asset('js/pages/email-template-editor.js') }}"></script>
@endpush
