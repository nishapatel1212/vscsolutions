<?php

namespace App\Http\Controllers;

use App\Jobs\SendQueuedEmailJob;
use App\Mail\MarketingEmail;
use App\Models\Customer;
use App\Models\EmailSend;
use App\Models\EmailTemplate;
use App\Services\Marketing\EmailHtmlWrapper;
use App\Services\Marketing\EmailTemplatePresets;
use App\Services\Marketing\HtmlSanitizer;
use App\Services\Marketing\MergeTagRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EmailTemplateController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly EmailHtmlWrapper $wrapper,
    ) {
    }

    public function index()
    {
        $templates = EmailTemplate::withCount('sends')->latest('id')->get();

        return view('admin_panel.email_templates.index', compact('templates'));
    }

    public function create()
    {
        $presets = EmailTemplatePresets::all();

        return view('admin_panel.email_templates.create', compact('presets'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        EmailTemplate::create([
            'name' => $request->name,
            'subject' => $request->subject,
            'body' => $this->sanitizer->clean($request->body),
        ]);

        return redirect()->route('email-templates.index')->with('success', 'Template created successfully.');
    }

    public function edit($id)
    {
        $template = EmailTemplate::findOrFail($id);

        return view('admin_panel.email_templates.edit', compact('template'));
    }

    public function update(Request $request, $id)
    {
        $template = EmailTemplate::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $template->update([
            'name' => $request->name,
            'subject' => $request->subject,
            'body' => $this->sanitizer->clean($request->body),
        ]);

        return redirect()->route('email-templates.index')->with('success', 'Template updated successfully.');
    }

    public function destroy($id)
    {
        EmailTemplate::findOrFail($id)->delete();

        return redirect()->route('email-templates.index')->with('success', 'Template deleted.');
    }

    public function showSend($id)
    {
        $template = EmailTemplate::findOrFail($id);
        $customers = Customer::whereNotNull('email')->where('email', '!=', '')->orderBy('name')->get();

        return view('admin_panel.email_templates.send', compact('template', 'customers'));
    }

    public function send(Request $request, $id)
    {
        $template = EmailTemplate::findOrFail($id);

        $request->validate([
            'customer_ids' => 'required|array|min:1',
            'customer_ids.*' => 'exists:customers,id',
        ]);

        $customers = Customer::whereIn('id', $request->customer_ids)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get();

        $queued = 0;

        foreach ($customers as $customer) {
            $vars = ['name' => $customer->name, 'first_name' => $customer->name, 'email' => $customer->email];
            $subject = MergeTagRenderer::render($template->subject, $vars);
            $body = $this->wrapper->wrap(MergeTagRenderer::render($template->body, $vars));

            $emailSend = EmailSend::create([
                'email_template_id' => $template->id,
                'customer_id' => $customer->id,
                'sent_by' => auth()->id(),
                'email' => $customer->email,
                'status' => 'queued',
            ]);

            SendQueuedEmailJob::dispatch(
                new MarketingEmail($subject, $body),
                $customer->email,
                $emailSend->id,
            );

            $queued++;
        }

        return redirect()->route('email-templates.index')->with('success', "Queued to {$queued} customer(s) — check the send log for delivery status.");
    }

    public function sendLog($id)
    {
        $template = EmailTemplate::findOrFail($id);
        $logs = $template->sends()->with('customer')->latest()->paginate(50);

        return view('admin_panel.email_templates.log', compact('template', 'logs'));
    }

    /**
     * TinyMCE's images_upload_handler — returns an absolute URL (emails
     * have no concept of a relative base), auto-shrinking anything wider
     * than 600px (an email body is never wider than that).
     */
    public function uploadImage(Request $request)
    {
        $request->validate([
            'file' => 'required|image|max:2048',
        ]);

        $file = $request->file('file');
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        $contents = file_get_contents($file->getRealPath());
        [$width, $height] = getimagesizefromstring($contents) ?: [null, null];

        if ($width && $width > 600) {
            $contents = $this->resizeToWidth($file->getRealPath(), $file->getClientOriginalExtension(), 600);
        }

        $disk->put('email-images/' . $filename, $contents);

        return response()->json([
            'location' => asset('storage/email-images/' . $filename),
        ]);
    }

    private function resizeToWidth(string $path, string $extension, int $maxWidth): string
    {
        $extension = strtolower($extension);
        $source = match ($extension) {
            'png' => imagecreatefrompng($path),
            'gif' => imagecreatefromgif($path),
            'webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : imagecreatefromjpeg($path),
            default => imagecreatefromjpeg($path),
        };

        if (!$source) {
            return file_get_contents($path);
        }

        $origW = imagesx($source);
        $origH = imagesy($source);
        $newW = $maxWidth;
        $newH = (int) round($origH * ($maxWidth / $origW));

        $resized = imagecreatetruecolor($newW, $newH);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        ob_start();
        match ($extension) {
            'png' => imagepng($resized),
            'gif' => imagegif($resized),
            default => imagejpeg($resized, null, 85),
        };

        return ob_get_clean();
    }

    /**
     * Renders the final, wrapped, merge-tag-filled HTML for the "Preview"
     * modal and for "Send test email" — works from whatever's currently in
     * the editor (not necessarily saved yet).
     */
    public function preview(Request $request)
    {
        $request->validate(['subject' => 'required|string', 'body' => 'required|string']);

        $vars = $this->sampleMergeVars();

        return response()->json([
            'subject' => MergeTagRenderer::render($request->subject, $vars),
            'html' => $this->wrapper->wrap(MergeTagRenderer::render($this->sanitizer->clean($request->body), $vars)),
        ]);
    }

    public function sendTest(Request $request)
    {
        $request->validate([
            'subject' => 'required|string',
            'body' => 'required|string',
            'email' => 'required|email',
        ]);

        $vars = $this->sampleMergeVars();
        $subject = '[TEST] ' . MergeTagRenderer::render($request->subject, $vars);
        $body = $this->wrapper->wrap(MergeTagRenderer::render($this->sanitizer->clean($request->body), $vars));

        SendQueuedEmailJob::dispatch(new MarketingEmail($subject, $body), $request->email);

        return response()->json(['success' => true]);
    }

    private function sampleMergeVars(): array
    {
        return [
            'first_name' => 'Jamie',
            'name' => 'Jamie',
            'company_name' => company('company_name'),
            'email' => 'jamie@example.com',
            'unsubscribe_url' => '#',
        ];
    }
}
