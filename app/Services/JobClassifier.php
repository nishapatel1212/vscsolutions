<?php

namespace App\Services;

use App\Services\Python\PythonSidecar;
use Illuminate\Support\Facades\Log;

/**
 * Maps a free-text job description to a job_type — shared by LeadIntakeService
 * (contact form + webhook) and ChatHandoverEngine (live chat handover) so
 * every lead-creation path classifies the same way.
 *
 * Prefers the Python sidecar (python-scripts/job_classifier.py) when it's
 * actually usable (see PythonSidecar::isAvailable() — off by default, since
 * shared hosting like Hostinger disables shell_exec entirely), otherwise
 * uses JobKeywordClassifier, a pure-PHP equivalent reading the same
 * job_type_keywords table. Either way, classification can never throw past
 * this class — a failure here means job_type is left null, never a 500 on
 * lead creation.
 */
class JobClassifier
{
    public function __construct(private readonly JobKeywordClassifier $phpClassifier)
    {
    }

    public function classify(string $description): ?string
    {
        if (PythonSidecar::isAvailable()) {
            try {
                return $this->classifyViaPython($description);
            } catch (\Throwable $e) {
                Log::warning('Python job classifier failed, falling back to the PHP keyword classifier', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        try {
            return $this->phpClassifier->classify($description);
        } catch (\Throwable $e) {
            Log::warning('PHP keyword classifier failed; leaving job_type unclassified', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Which classifier is actually active right now — shown on System
     * Health so it's obvious at a glance whether the Python sidecar is in
     * play or this fell back to the PHP keyword classifier.
     */
    public function activeDriver(): string
    {
        return PythonSidecar::isAvailable() ? 'python' : 'php';
    }

    private function classifyViaPython(string $description): ?string
    {
        $pythonPath = config('latin.python_path');
        $scriptPath = config('latin.scripts_path') . '/job_classifier.py';

        $escaped = escapeshellarg($description);
        $output = shell_exec("\"$pythonPath\" \"$scriptPath\" --classify $escaped");

        $data = json_decode((string) $output, true);

        return $data['job_type'] ?? null;
    }
}
