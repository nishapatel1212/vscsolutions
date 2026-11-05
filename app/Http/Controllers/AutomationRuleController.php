<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\EmailTemplate;
use App\Models\SmsTemplate;
use Illuminate\Http\Request;

class AutomationRuleController extends Controller
{
    public function index()
    {
        $rules = AutomationRule::with(['smsTemplate', 'emailTemplate'])->latest('id')->get();

        return view('admin_panel.settings.automation_rules.index', compact('rules'));
    }

    public function create()
    {
        $smsTemplates = SmsTemplate::orderBy('name')->get();
        $emailTemplates = EmailTemplate::orderBy('name')->get();

        return view('admin_panel.settings.automation_rules.create', compact('smsTemplates', 'emailTemplates'));
    }

    public function store(Request $request)
    {
        $data = $this->validateRule($request);

        AutomationRule::create($data);

        return redirect()->route('settings.automation-rules.index')->with('success', 'Automation rule created.');
    }

    public function edit($id)
    {
        $rule = AutomationRule::findOrFail($id);
        $smsTemplates = SmsTemplate::orderBy('name')->get();
        $emailTemplates = EmailTemplate::orderBy('name')->get();

        return view('admin_panel.settings.automation_rules.edit', compact('rule', 'smsTemplates', 'emailTemplates'));
    }

    public function update(Request $request, $id)
    {
        $rule = AutomationRule::findOrFail($id);
        $data = $this->validateRule($request);

        $rule->update($data);

        return redirect()->route('settings.automation-rules.index')->with('success', 'Automation rule updated.');
    }

    public function destroy($id)
    {
        AutomationRule::findOrFail($id)->delete();

        return redirect()->route('settings.automation-rules.index')->with('success', 'Automation rule deleted.');
    }

    public function toggle($id)
    {
        $rule = AutomationRule::findOrFail($id);
        $rule->update(['enabled' => !$rule->enabled]);

        return redirect()->route('settings.automation-rules.index')
            ->with('success', $rule->enabled ? 'Rule enabled.' : 'Rule disabled.');
    }

    private function validateRule(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_type' => 'required|in:job_reminder,quote_followup,invoice_due',
            'channel' => 'required|in:sms,email',
            'sms_template_id' => 'required_if:channel,sms|nullable|exists:sms_templates,id',
            'email_template_id' => 'required_if:channel,email|nullable|exists:email_templates,id',
            'offset_value' => 'required|integer|min:1',
            'offset_unit' => 'required|in:hours,days',
            'offset_direction' => 'required|in:before,after',
            'enabled' => 'nullable|boolean',
        ]);

        $data['enabled'] = $request->boolean('enabled');
        $data['sms_template_id'] = $data['channel'] === 'sms' ? $data['sms_template_id'] : null;
        $data['email_template_id'] = $data['channel'] === 'email' ? $data['email_template_id'] : null;

        return $data;
    }
}
