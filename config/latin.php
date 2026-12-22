<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Python AI sidecar
    |--------------------------------------------------------------------------
    |
    | Technical/environment settings only. Business-identity facts (company
    | name, ABN, REC number, bank details, logo paths, etc.) live in the
    | company_settings database table instead — see App\Models\CompanySetting
    | and the company() helper in app/helpers.php.
    |
    */

    'python_path' => env('PYTHON_PATH', 'python'),
    'scripts_path' => base_path('python-scripts'),

    // Off by default — shared hosting (Hostinger) disables shell_exec, so
    // every shell_exec() call site falls back to a pure-PHP equivalent
    // regardless of this setting (see App\Services\Python\PythonSidecar).
    // Only turn this on for a deployment that actually has a working
    // Python environment and wants the (slightly richer) Python-side
    // behaviour instead of the PHP fallback.
    'use_python' => env('LATIN_USE_PYTHON', false),
];
