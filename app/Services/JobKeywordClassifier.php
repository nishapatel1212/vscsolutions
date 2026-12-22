<?php

namespace App\Services;

use App\Models\JobTypeKeyword;

/**
 * Pure-PHP fallback for JobClassifier — reads the same job_type_keywords
 * table python-scripts/job_classifier.py uses, so Settings > Job Type
 * Keywords stays the one place to manage this regardless of which
 * classifier is actually running. Used whenever the Python sidecar isn't
 * available (see App\Services\Python\PythonSidecar) — which, on
 * Hostinger-style shared hosting with shell_exec disabled, is always.
 *
 * Unlike the Python version (first keyword match wins, dict order), this
 * scores every matching keyword by length and sums per job_type, so a
 * description matching several keywords for one job_type — or one long,
 * specific keyword — outranks a single short, generic one.
 */
class JobKeywordClassifier
{
    public function classify(string $description): ?string
    {
        $haystack = mb_strtolower(trim($description));

        if ($haystack === '') {
            return null;
        }

        $scores = [];

        foreach ($this->activeKeywords() as $keyword => $jobType) {
            if ($keyword !== '' && str_contains($haystack, $keyword)) {
                $scores[$jobType] = ($scores[$jobType] ?? 0) + mb_strlen($keyword);
            }
        }

        if (empty($scores)) {
            return null;
        }

        arsort($scores);

        return array_key_first($scores);
    }

    /**
     * @return array<string, string> lowercased keyword => job_type
     */
    private function activeKeywords(): array
    {
        return JobTypeKeyword::where('active', true)
            ->pluck('job_type', 'keyword')
            ->mapWithKeys(fn ($jobType, $keyword) => [mb_strtolower($keyword) => $jobType])
            ->all();
    }
}
