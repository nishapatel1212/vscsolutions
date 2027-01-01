<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Models\MarketingCampaign;
use App\Models\MarketingContact;
use App\Services\Marketing\BrevoMailer;
use App\Services\Marketing\EmailHtmlWrapper;
use App\Services\Marketing\MarketingCampaignSender;
use App\Services\Marketing\MergeTagRenderer;
use Illuminate\Http\Request;

class MarketingCampaignController extends Controller
{
    public function index()
    {
        $campaigns = MarketingCampaign::with('emailTemplate')->latest()->get();

        return view('admin_panel.marketing.campaigns.index', compact('campaigns'));
    }

    public function create()
    {
        $templates = EmailTemplate::orderBy('name')->get();
        $tags = $this->allTags();

        return view('admin_panel.marketing.campaigns.create', compact('templates', 'tags'));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedCampaign($request);

        $campaign = MarketingCampaign::create($validated);

        return redirect()->route('marketing.campaigns.edit', $campaign->id)->with('success', 'Campaign created.');
    }

    public function edit($id)
    {
        $campaign = MarketingCampaign::findOrFail($id);
        $templates = EmailTemplate::orderBy('name')->get();
        $tags = $this->allTags();
        $matchingCount = app(MarketingCampaignSender::class)->matchingContacts($campaign)->count();

        $previewSubject = $previewBody = null;
        if ($campaign->emailTemplate) {
            $previewVars = ['first_name' => 'Jamie', 'company_name' => 'Acme Co', 'email' => 'jamie@example.com', 'unsubscribe_url' => '#'];
            $previewSubject = MergeTagRenderer::render($campaign->emailTemplate->subject, $previewVars);
            $previewBody = MergeTagRenderer::render($campaign->emailTemplate->body, $previewVars);
        }

        return view('admin_panel.marketing.campaigns.edit', compact('campaign', 'templates', 'tags', 'matchingCount', 'previewSubject', 'previewBody'));
    }

    public function update(Request $request, $id)
    {
        $campaign = MarketingCampaign::findOrFail($id);
        $campaign->update($this->validatedCampaign($request));

        return redirect()->route('marketing.campaigns.edit', $campaign->id)->with('success', 'Campaign updated.');
    }

    public function destroy($id)
    {
        $campaign = MarketingCampaign::findOrFail($id);

        if ($campaign->status !== 'draft') {
            return back()->with('error', 'Only a draft campaign can be deleted — pause it first if it has already started sending.');
        }

        $campaign->delete();

        return redirect()->route('marketing.campaigns.index')->with('success', 'Campaign deleted.');
    }

    public function duplicate($id)
    {
        $campaign = MarketingCampaign::findOrFail($id);

        $copy = MarketingCampaign::create([
            'name' => $campaign->name . ' (copy)',
            'email_template_id' => $campaign->email_template_id,
            'segment_filter' => $campaign->segment_filter,
            'status' => 'draft',
        ]);

        return redirect()->route('marketing.campaigns.edit', $copy->id)->with('success', 'Campaign duplicated.');
    }

    private function validatedCampaign(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email_template_id' => 'required|exists:email_templates,id',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
        ]);

        return [
            'name' => $validated['name'],
            'email_template_id' => $validated['email_template_id'],
            'segment_filter' => !empty($validated['tags']) ? ['tags' => $validated['tags']] : null,
        ];
    }

    public function sendTest(Request $request, $id, BrevoMailer $mailer, EmailHtmlWrapper $wrapper)
    {
        $campaign = MarketingCampaign::with('emailTemplate')->findOrFail($id);
        $request->validate(['email' => 'required|email']);

        if (!$campaign->emailTemplate) {
            return back()->with('error', 'Pick an email template first.');
        }

        $previewVars = ['first_name' => 'Test', 'company_name' => 'Test Co', 'email' => $request->email, 'unsubscribe_url' => '#'];
        $subject = '[TEST] ' . MergeTagRenderer::render($campaign->emailTemplate->subject, $previewVars);
        $body = $wrapper->wrap(MergeTagRenderer::render($campaign->emailTemplate->body, $previewVars));

        $result = $mailer->send($request->email, 'Test', $subject, $body);

        return back()->with($result['success'] ? 'success' : 'error', $result['success'] ? 'Test email sent.' : ('Failed to send test: ' . $result['error']));
    }

    public function sendNow($id, MarketingCampaignSender $sender)
    {
        $campaign = MarketingCampaign::findOrFail($id);
        $sender->start($campaign);

        return back()->with('success', 'Campaign queued — sending will continue automatically within the daily cap.');
    }

    public function schedule(Request $request, $id)
    {
        $campaign = MarketingCampaign::findOrFail($id);
        $request->validate(['scheduled_at' => 'required|date|after:now']);

        $campaign->update(['status' => 'scheduled', 'scheduled_at' => $request->scheduled_at]);

        return back()->with('success', 'Campaign scheduled.');
    }

    public function pause($id)
    {
        MarketingCampaign::findOrFail($id)->update(['status' => 'paused']);

        return back()->with('success', 'Campaign paused — remaining queued emails will not be sent until resumed.');
    }

    public function resume($id)
    {
        MarketingCampaign::findOrFail($id)->update(['status' => 'sending']);

        return back()->with('success', 'Campaign resumed.');
    }

    public function report($id)
    {
        $campaign = MarketingCampaign::with('emailTemplate')->findOrFail($id);
        $stats = $campaign->stats();

        return view('admin_panel.marketing.campaigns.report', compact('campaign', 'stats'));
    }

    private function allTags(): array
    {
        return MarketingContact::whereNotNull('tags')->pluck('tags')
            ->flatten()
            ->unique()
            ->values()
            ->all();
    }
}
