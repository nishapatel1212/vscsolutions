<?php

namespace App\Services\Python;

/**
 * Whether the Python AI sidecar (python-scripts/*.py, invoked via
 * shell_exec) can actually be used on this server. Hostinger's shared
 * hosting disables shell_exec entirely — calling it there throws
 * "Call to undefined function shell_exec()", a fatal \Error, not a catchable
 * failure from the script itself — so every call site must check this
 * *before* attempting to shell out, not just try/catch around it.
 *
 * Checked by JobClassifier (falls back to a pure-PHP keyword classifier)
 * and QuoteController::aiDraft()/checkPrice() (degrade to a friendly
 * message instead of a 500). See config/latin.php's 'use_python' — off by
 * default; a deployment with a real Python environment available can turn
 * it on.
 */
class PythonSidecar
{
    public static function isAvailable(): bool
    {
        if (!config('latin.use_python')) {
            return false;
        }

        if (!function_exists('shell_exec')) {
            return false;
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return !in_array('shell_exec', $disabled, true);
    }
}
