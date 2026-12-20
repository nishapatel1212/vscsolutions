@php
    $steps = old('steps', isset($workflow) && $workflow ? $workflow->steps->map(fn($s) => [
        'channel' => $s->channel,
        'sms_template_id' => $s->sms_template_id,
        'email_template_id' => $s->email_template_id,
        'delay_value' => $s->delay_value,
        'delay_unit' => $s->delay_unit,
        'stop_if_field' => $s->stop_if_field,
        'stop_if_operator' => $s->stop_if_operator,
        'stop_if_value' => $s->stop_if_value,
    ])->toArray() : []);

    if (empty($steps)) {
        $steps = [[
            'channel' => 'sms', 'sms_template_id' => '', 'email_template_id' => '',
            'delay_value' => 0, 'delay_unit' => 'hours',
            'stop_if_field' => '', 'stop_if_operator' => '', 'stop_if_value' => '',
        ]];
    }
@endphp

<div class="panel mb-4">
    <div class="panel-header">
        <h5><i class="fas fa-diagram-project me-2"></i> Workflow Details</h5>
    </div>

    <div class="p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Workflow Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $workflow->name ?? '') }}" placeholder="e.g. New Lead Follow-up" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label">Trigger <span class="text-danger">*</span></label>
                <select name="trigger_event" class="form-control @error('trigger_event') is-invalid @enderror" required>
                    <option value="lead_created" {{ old('trigger_event', $workflow->trigger_event ?? '') == 'lead_created' ? 'selected' : '' }}>Lead Created — a new inquiry comes in</option>
                    <option value="quote_sent" {{ old('trigger_event', $workflow->trigger_event ?? '') == 'quote_sent' ? 'selected' : '' }}>Quote Sent — a quote is sent to a customer</option>
                    <option value="job_completed" {{ old('trigger_event', $workflow->trigger_event ?? '') == 'job_completed' ? 'selected' : '' }}>Job Completed — e.g. a review-request sequence</option>
                    <option value="lead_stale" {{ old('trigger_event', $workflow->trigger_event ?? '') == 'lead_stale' ? 'selected' : '' }}>Lead Stale — a new lead hasn't been contacted in {{ \App\Services\Notifications\WorkflowEngine::STALE_LEAD_DAYS }} days</option>
                </select>
                @error('trigger_event') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" name="enabled" id="workflow-enabled" value="1" {{ old('enabled', $workflow->enabled ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="workflow-enabled">Enabled</label>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="panel mb-4">
    <div class="panel-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list-ol me-2"></i> Steps</h5>
        <button type="button" id="addWorkflowStep" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-plus"></i> Add Step
        </button>
    </div>

    <div class="p-4">
        <div id="workflowSteps">
            @foreach($steps as $i => $step)
                <div class="workflow-step-row border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="step-number">Step {{ $i + 1 }}</strong>
                        <button type="button" class="btn-icon remove-workflow-step" title="Remove step" style="border:none;background:none;color:var(--danger);">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Channel</label>
                            <select name="steps[{{ $i }}][channel]" class="form-control step-channel" required>
                                <option value="sms" {{ $step['channel'] == 'sms' ? 'selected' : '' }}>SMS</option>
                                <option value="email" {{ $step['channel'] == 'email' ? 'selected' : '' }}>Email</option>
                            </select>
                        </div>

                        <div class="col-md-5 step-sms-template-wrap" style="{{ $step['channel'] !== 'sms' ? 'display:none;' : '' }}">
                            <label class="form-label">SMS Template</label>
                            <select name="steps[{{ $i }}][sms_template_id]" class="form-control">
                                <option value="">Select a template&hellip;</option>
                                @foreach($smsTemplates as $template)
                                    <option value="{{ $template->id }}" {{ ($step['sms_template_id'] ?? '') == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-5 step-email-template-wrap" style="{{ $step['channel'] !== 'email' ? 'display:none;' : '' }}">
                            <label class="form-label">Email Template</label>
                            <select name="steps[{{ $i }}][email_template_id]" class="form-control">
                                <option value="">Select a template&hellip;</option>
                                @foreach($emailTemplates as $template)
                                    <option value="{{ $template->id }}" {{ ($step['email_template_id'] ?? '') == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Delay</label>
                            <input type="number" min="0" name="steps[{{ $i }}][delay_value]" class="form-control" value="{{ $step['delay_value'] }}" required>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Unit</label>
                            <select name="steps[{{ $i }}][delay_unit]" class="form-control">
                                <option value="hours" {{ $step['delay_unit'] == 'hours' ? 'selected' : '' }}>Hours</option>
                                <option value="days" {{ $step['delay_unit'] == 'days' ? 'selected' : '' }}>Days</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-12">
                            <small class="text-muted">
                                Optional — cancel the rest of the sequence before sending this step if a condition is met (e.g. field <code>status</code>, operator <code>!=</code>, value <code>sent</code> stops a quote follow-up once it's no longer sent):
                            </small>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="steps[{{ $i }}][stop_if_field]" class="form-control form-control-sm" placeholder="Field, e.g. status" value="{{ $step['stop_if_field'] ?? '' }}">
                        </div>
                        <div class="col-md-3">
                            <select name="steps[{{ $i }}][stop_if_operator]" class="form-control form-control-sm">
                                <option value="">(no condition)</option>
                                <option value="=" {{ ($step['stop_if_operator'] ?? '') == '=' ? 'selected' : '' }}>equals</option>
                                <option value="!=" {{ ($step['stop_if_operator'] ?? '') == '!=' ? 'selected' : '' }}>not equals</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="text" name="steps[{{ $i }}][stop_if_value]" class="form-control form-control-sm" placeholder="Value, e.g. sent" value="{{ $step['stop_if_value'] ?? '' }}">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <template id="workflowStepTemplate">
            <div class="workflow-step-row border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="step-number">Step</strong>
                    <button type="button" class="btn-icon remove-workflow-step" title="Remove step" style="border:none;background:none;color:var(--danger);">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Channel</label>
                        <select name="steps[__INDEX__][channel]" class="form-control step-channel" required>
                            <option value="sms">SMS</option>
                            <option value="email">Email</option>
                        </select>
                    </div>

                    <div class="col-md-5 step-sms-template-wrap">
                        <label class="form-label">SMS Template</label>
                        <select name="steps[__INDEX__][sms_template_id]" class="form-control">
                            <option value="">Select a template&hellip;</option>
                            @foreach($smsTemplates as $template)
                                <option value="{{ $template->id }}">{{ $template->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-5 step-email-template-wrap" style="display:none;">
                        <label class="form-label">Email Template</label>
                        <select name="steps[__INDEX__][email_template_id]" class="form-control">
                            <option value="">Select a template&hellip;</option>
                            @foreach($emailTemplates as $template)
                                <option value="{{ $template->id }}">{{ $template->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Delay</label>
                        <input type="number" min="0" name="steps[__INDEX__][delay_value]" class="form-control" value="0" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Unit</label>
                        <select name="steps[__INDEX__][delay_unit]" class="form-control">
                            <option value="hours">Hours</option>
                            <option value="days">Days</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-12">
                        <small class="text-muted">
                            Optional — cancel the rest of the sequence before sending this step if a condition is met:
                        </small>
                    </div>
                    <div class="col-md-4">
                        <input type="text" name="steps[__INDEX__][stop_if_field]" class="form-control form-control-sm" placeholder="Field, e.g. status">
                    </div>
                    <div class="col-md-3">
                        <select name="steps[__INDEX__][stop_if_operator]" class="form-control form-control-sm">
                            <option value="">(no condition)</option>
                            <option value="=">equals</option>
                            <option value="!=">not equals</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="text" name="steps[__INDEX__][stop_if_value]" class="form-control form-control-sm" placeholder="Value, e.g. sent">
                    </div>
                </div>
            </div>
        </template>

        <small class="text-muted d-block mt-2">
            <i class="fas fa-info-circle"></i>
            Template placeholders available in workflow steps: <code>@{{name}}</code>, <code>@{{company_name}}</code>.
        </small>
    </div>
</div>

<div class="text-center mb-5">
    <button type="submit" class="btn btn-gold btn-lg">
        <i class="fas fa-save"></i> Save Workflow
    </button>
    <a href="{{ route('settings.workflows.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
</div>

@push('scripts')
<script src="{{ asset('js/pages/workflow-form.js') }}"></script>
@endpush
