<?php

namespace App\Services;

use App\Models\Worker;
use App\Services\Notifications\WorkflowEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared "a worker applied" logic for the server-to-server applicants
 * webhook (WorkerWebhookController, POST /api/workers/applicants).
 * Mirrors LeadIntakeService's idempotency/dedupe shape.
 */
class WorkerIntakeService
{
    public const DEDUPE_WINDOW_MINUTES = 10;
    public const MAX_CV_BYTES = 5 * 1024 * 1024;
    public const ALLOWED_CV_EXTENSIONS = ['pdf', 'doc', 'docx'];

    /**
     * @return array{worker: Worker, duplicate: bool}
     */
    public function ingest(array $data): array
    {
        $externalId = $data['external_id'] ?? null;

        if ($externalId && $existing = Worker::where('external_id', $externalId)->first()) {
            return ['worker' => $existing, 'duplicate' => true];
        }

        if ($recent = $this->findRecentDuplicate($data)) {
            $recent->update([
                'notes' => $this->appendNote($recent->notes, $data['notes'] ?? null),
                'external_id' => $recent->external_id ?: $externalId,
            ]);

            return ['worker' => $recent, 'duplicate' => true];
        }

        $worker = Worker::create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'suburb' => $data['suburb'] ?? null,
            'role' => $data['role'],
            'licence_no' => $data['licence_no'] ?? null,
            'licence_expiry' => $data['licence_expiry'] ?? null,
            'white_card' => $data['white_card'] ?? false,
            'white_card_no' => $data['white_card_no'] ?? null,
            'employment_type' => $data['employment_type'] ?? 'casual',
            'abn' => $data['abn'] ?? null,
            'days_available' => $data['days_available'] ?? null,
            'experience_years' => $data['experience_years'] ?? null,
            'own_transport' => $data['own_transport'] ?? false,
            'notes' => $data['notes'] ?? null,
            'cv_path' => $this->storeCvOrNull($data),
            'source' => $data['source'] ?? 'website',
            'external_id' => $externalId,
            'status' => 'applicant',
        ]);

        $this->notifyWorkflow($worker);

        return ['worker' => $worker, 'duplicate' => false];
    }

    private function findRecentDuplicate(array $data): ?Worker
    {
        $since = Carbon::now()->subMinutes(self::DEDUPE_WINDOW_MINUTES);

        if (!empty($data['email'])) {
            $match = Worker::where('email', $data['email'])
                ->where('created_at', '>=', $since)
                ->latest()
                ->first();

            if ($match) {
                return $match;
            }
        }

        if (!empty($data['phone'])) {
            return Worker::where('phone', $data['phone'])
                ->where('created_at', '>=', $since)
                ->latest()
                ->first();
        }

        return null;
    }

    /**
     * Never fails the request over a bad CV upload — a malformed/oversized
     * attachment is logged and skipped, not a 422/500.
     */
    private function storeCvOrNull(array $data): ?string
    {
        $base64 = $data['cv_base64'] ?? null;
        $ext = strtolower((string) ($data['cv_ext'] ?? ''));

        if (!$base64 || !in_array($ext, self::ALLOWED_CV_EXTENSIONS, true)) {
            return null;
        }

        $contents = base64_decode($base64, true);

        if ($contents === false || strlen($contents) === 0 || strlen($contents) > self::MAX_CV_BYTES) {
            Log::warning('Worker applicant CV upload skipped (invalid or too large)', ['ext' => $ext]);

            return null;
        }

        $path = 'private/cvs/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . $ext;

        Storage::disk('local')->put($path, $contents);

        return $path;
    }

    private function notifyWorkflow(Worker $worker): void
    {
        try {
            app(WorkflowEngine::class)->startAllFor('worker_applied', $worker);
        } catch (\Throwable $e) {
            // A worker application must still be saved even if the
            // notification/workflow side fails outright.
            Log::warning('worker_applied workflow failed to start', ['error' => $e->getMessage()]);
        }
    }

    private function appendNote(?string $existing, ?string $incoming): ?string
    {
        $incoming = trim((string) $incoming);

        if ($incoming === '') {
            return $existing;
        }

        $existing = trim((string) $existing);

        return ($existing !== '' ? $existing . "\n\n" : '') . '--- ' . now()->toDayDateTimeString() . " ---\n" . $incoming;
    }
}
