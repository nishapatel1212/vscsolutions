<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Models\SmsTemplate;
use App\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkflowController extends Controller
{
    public function index()
    {
        $workflows = Workflow::withCount('steps')->latest('id')->get();

        return view('admin_panel.settings.workflows.index', compact('workflows'));
    }

    public function create()
    {
        $smsTemplates = SmsTemplate::orderBy('name')->get();
        $emailTemplates = EmailTemplate::orderBy('name')->get();

        return view('admin_panel.settings.workflows.create', compact('smsTemplates', 'emailTemplates'));
    }

    public function store(Request $request)
    {
        $data = $this->validateWorkflow($request);

        DB::transaction(function () use ($data) {
            $workflow = Workflow::create([
                'name' => $data['name'],
                'trigger_event' => $data['trigger_event'],
                'enabled' => $data['enabled'],
            ]);

            $this->saveSteps($workflow, $data['steps']);
        });

        return redirect()->route('settings.workflows.index')->with('success', 'Workflow created.');
    }

    public function edit($id)
    {
        $workflow = Workflow::with('steps')->findOrFail($id);
        $smsTemplates = SmsTemplate::orderBy('name')->get();
        $emailTemplates = EmailTemplate::orderBy('name')->get();

        return view('admin_panel.settings.workflows.edit', compact('workflow', 'smsTemplates', 'emailTemplates'));
    }

    public function update(Request $request, $id)
    {
        $workflow = Workflow::findOrFail($id);
        $data = $this->validateWorkflow($request);

        DB::transaction(function () use ($workflow, $data) {
            $workflow->update([
                'name' => $data['name'],
                'trigger_event' => $data['trigger_event'],
                'enabled' => $data['enabled'],
            ]);

            $workflow->steps()->delete();
            $this->saveSteps($workflow, $data['steps']);
        });

        return redirect()->route('settings.workflows.index')->with('success', 'Workflow updated.');
    }

    public function destroy($id)
    {
        Workflow::findOrFail($id)->delete();

        return redirect()->route('settings.workflows.index')->with('success', 'Workflow deleted.');
    }

    public function toggle($id)
    {
        $workflow = Workflow::findOrFail($id);
        $workflow->update(['enabled' => !$workflow->enabled]);

        return redirect()->route('settings.workflows.index')
            ->with('success', $workflow->enabled ? 'Workflow enabled.' : 'Workflow disabled.');
    }

    private function validateWorkflow(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_event' => 'required|in:lead_created,quote_sent,job_completed,lead_stale',
            'enabled' => 'nullable|boolean',

            'steps' => 'required|array|min:1',
            'steps.*.channel' => 'required|in:sms,email',
            'steps.*.sms_template_id' => 'nullable|exists:sms_templates,id',
            'steps.*.email_template_id' => 'nullable|exists:email_templates,id',
            'steps.*.delay_value' => 'required|integer|min:0',
            'steps.*.delay_unit' => 'required|in:hours,days',
            'steps.*.stop_if_field' => 'nullable|string|max:255',
            'steps.*.stop_if_operator' => 'nullable|in:=,!=',
            'steps.*.stop_if_value' => 'nullable|string|max:255',
        ]);

        $data['enabled'] = $request->boolean('enabled');

        foreach ($data['steps'] as $i => $step) {
            $data['steps'][$i]['sms_template_id'] = $step['channel'] === 'sms' ? ($step['sms_template_id'] ?? null) : null;
            $data['steps'][$i]['email_template_id'] = $step['channel'] === 'email' ? ($step['email_template_id'] ?? null) : null;
        }

        return $data;
    }

    private function saveSteps(Workflow $workflow, array $steps): void
    {
        foreach ($steps as $i => $step) {
            $workflow->steps()->create([
                'step_order' => $i,
                'channel' => $step['channel'],
                'sms_template_id' => $step['sms_template_id'],
                'email_template_id' => $step['email_template_id'],
                'delay_value' => $step['delay_value'],
                'delay_unit' => $step['delay_unit'],
                'stop_if_field' => $step['stop_if_field'] ?? null,
                'stop_if_operator' => $step['stop_if_operator'] ?? null,
                'stop_if_value' => $step['stop_if_value'] ?? null,
            ]);
        }
    }
}
