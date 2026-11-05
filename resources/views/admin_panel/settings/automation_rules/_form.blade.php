@php
    $old = fn($field, $default = null) => old($field, $rule->{$field} ?? $default);
@endphp

<div class="panel mb-4">
    <div class="panel-header">
        <h5><i class="fas fa-robot me-2"></i> Rule Details</h5>
    </div>

    <div class="p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Rule Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ $old('name') }}" placeholder="e.g. Job Reminder (1 day before)" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label">Trigger Type <span class="text-danger">*</span></label>
                <select name="trigger_type" class="form-control @error('trigger_type') is-invalid @enderror" required>
                    <option value="job_reminder" {{ $old('trigger_type') == 'job_reminder' ? 'selected' : '' }}>Job Reminder — before a scheduled job</option>
                    <option value="quote_followup" {{ $old('trigger_type') == 'quote_followup' ? 'selected' : '' }}>Quote Follow-up — after a quote is sent, not yet accepted</option>
                    <option value="invoice_due" {{ $old('trigger_type') == 'invoice_due' ? 'selected' : '' }}>Invoice Due — after an invoice's due date, still unpaid</option>
                </select>
                @error('trigger_type') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <label class="form-label">Channel <span class="text-danger">*</span></label>
                <select name="channel" id="automation-channel" class="form-control @error('channel') is-invalid @enderror" required>
                    <option value="sms" {{ $old('channel') == 'sms' ? 'selected' : '' }}>SMS</option>
                    <option value="email" {{ $old('channel') == 'email' ? 'selected' : '' }}>Email</option>
                </select>
                @error('channel') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-8" id="automation-sms-template-wrap">
                <label class="form-label">SMS Template</label>
                <select name="sms_template_id" class="form-control @error('sms_template_id') is-invalid @enderror">
                    <option value="">Select a template&hellip;</option>
                    @foreach($smsTemplates as $template)
                        <option value="{{ $template->id }}" {{ $old('sms_template_id') == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>
                    @endforeach
                </select>
                @error('sms_template_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-8" id="automation-email-template-wrap">
                <label class="form-label">Email Template</label>
                <select name="email_template_id" class="form-control @error('email_template_id') is-invalid @enderror">
                    <option value="">Select a template&hellip;</option>
                    @foreach($emailTemplates as $template)
                        <option value="{{ $template->id }}" {{ $old('email_template_id') == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>
                    @endforeach
                </select>
                @error('email_template_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="row g-3 mt-1">
            <div class="col-md-3">
                <label class="form-label">Offset Value <span class="text-danger">*</span></label>
                <input type="number" min="1" name="offset_value" class="form-control @error('offset_value') is-invalid @enderror" value="{{ $old('offset_value', 1) }}" required>
                @error('offset_value') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label">Unit <span class="text-danger">*</span></label>
                <select name="offset_unit" class="form-control @error('offset_unit') is-invalid @enderror" required>
                    <option value="hours" {{ $old('offset_unit') == 'hours' ? 'selected' : '' }}>Hours</option>
                    <option value="days" {{ $old('offset_unit', 'days') == 'days' ? 'selected' : '' }}>Days</option>
                </select>
                @error('offset_unit') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-3">
                <label class="form-label">Direction <span class="text-danger">*</span></label>
                <select name="offset_direction" class="form-control @error('offset_direction') is-invalid @enderror" required>
                    <option value="before" {{ $old('offset_direction') == 'before' ? 'selected' : '' }}>Before</option>
                    <option value="after" {{ $old('offset_direction', 'after') == 'after' ? 'selected' : '' }}>After</option>
                </select>
                @error('offset_direction') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" name="enabled" id="automation-enabled" value="1" {{ $old('enabled', $rule->enabled ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="automation-enabled">Enabled</label>
                </div>
            </div>
        </div>

        <small class="text-muted d-block mt-2">
            <i class="fas fa-info-circle"></i>
            Template placeholders available: <code>@{{name}}</code>, <code>@{{job_date}}</code>, <code>@{{job_time}}</code>, <code>@{{quote_number}}</code>, <code>@{{invoice_number}}</code>, <code>@{{amount}}</code>, <code>@{{company_name}}</code>, <code>@{{payment_link}}</code> (invoice due reminders only — a link to the customer's online payment page).
        </small>
    </div>
</div>

<div class="text-center mb-5">
    <button type="submit" class="btn btn-gold btn-lg">
        <i class="fas fa-save"></i> Save Rule
    </button>
    <a href="{{ route('settings.automation-rules.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
</div>

@push('scripts')
<script src="{{ asset('js/pages/automation-rules-form.js') }}"></script>
@endpush
