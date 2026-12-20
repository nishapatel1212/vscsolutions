<?php

namespace App\Services;

/**
 * Thin wrapper around python-scripts/job_classifier.py — shared by
 * LeadController (contact form) and ChatHandoverEngine (live chat
 * handover) so both classify a free-text description the same way.
 */
class JobClassifier
{
    public function classify(string $description): ?string
    {
        $pythonPath = config('latin.python_path');
        $scriptPath = config('latin.scripts_path') . '/job_classifier.py';

        $escaped = escapeshellarg($description);
        $output = shell_exec("\"$pythonPath\" \"$scriptPath\" --classify $escaped");

        $data = json_decode($output, true);

        return $data['job_type'] ?? null;
    }
}
