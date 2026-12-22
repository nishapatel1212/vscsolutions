<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesLeadWebhookKey;
use App\Services\WorkerIntakeService;
use Illuminate\Http\Request;

/**
 * Server-to-server intake for the "work with us" applicant form — same
 * auth/throttle shape as LeadWebhookController (shared X-Lead-Api-Key
 * secret), since both are form-plugin webhooks that can't post from the
 * browser directly.
 */
class WorkerWebhookController extends Controller
{
    use ValidatesLeadWebhookKey;

    public function __construct(private readonly WorkerIntakeService $intake)
    {
    }

    /**
     * Full day name (any case) -> the 3-letter lowercase form stored on
     * Worker::days_available / matched against ServiceJobController's
     * scheduled-weekday filter.
     */
    private const DAY_ALIASES = [
        'mon' => 'mon', 'monday' => 'mon',
        'tue' => 'tue', 'tues' => 'tue', 'tuesday' => 'tue',
        'wed' => 'wed', 'weds' => 'wed', 'wednesday' => 'wed',
        'thu' => 'thu', 'thur' => 'thu', 'thurs' => 'thu', 'thursday' => 'thu',
        'fri' => 'fri', 'friday' => 'fri',
        'sat' => 'sat', 'saturday' => 'sat',
        'sun' => 'sun', 'sunday' => 'sun',
    ];

    /**
     * Normalises days_available to lowercase 3-letter codes before
     * validation, so the webhook accepts any case/short/full form
     * ("Mon", "monday", "THURSDAY", ...) instead of rejecting anything
     * that isn't already exactly "mon".."sun". Unrecognised values are
     * left as-is so the existing `in:mon,...` rule still rejects them.
     */
    private function normaliseDaysAvailable(Request $request): void
    {
        if (!is_array($request->days_available)) {
            return;
        }

        $normalised = array_map(function ($day) {
            $key = strtolower(trim((string) $day));

            return self::DAY_ALIASES[$key] ?? $day;
        }, $request->days_available);

        $request->merge(['days_available' => $normalised]);
    }

    public function store(Request $request)
    {
        if (!$this->hasValidApiKey($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $this->normaliseDaysAvailable($request);

        $validated = validator($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'suburb' => 'nullable|string|max:255',
            'role' => 'required|in:electrician,apprentice,trade_assistant',
            'licence_no' => 'nullable|string|max:100',
            'licence_expiry' => 'nullable|date',
            'white_card' => 'nullable|boolean',
            'white_card_no' => 'nullable|string|max:100',
            'employment_type' => 'nullable|in:casual,abn,either',
            'abn' => 'nullable|string|max:20',
            'days_available' => 'nullable|array',
            'days_available.*' => 'in:mon,tue,wed,thu,fri,sat,sun',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'own_transport' => 'nullable|boolean',
            'notes' => 'nullable|string|max:2000',
            'cv_base64' => 'nullable|string',
            'cv_ext' => 'nullable|string|in:pdf,doc,docx',
            'source' => 'nullable|string|max:100',
            'external_id' => 'nullable|string|max:255',
        ]);

        $validated->after(function ($validator) use ($request) {
            if (!$request->filled('phone') && !$request->filled('email')) {
                $validator->errors()->add('phone', 'Either phone or email is required.');
            }
        });

        if ($validated->fails()) {
            return response()->json(['success' => false, 'errors' => $validated->errors()], 422);
        }

        $result = $this->intake->ingest($validated->validated());

        return response()->json([
            'success' => true,
            'id' => $result['worker']->id,
            'duplicate' => $result['duplicate'],
        ], $result['duplicate'] ? 200 : 201);
    }
}
