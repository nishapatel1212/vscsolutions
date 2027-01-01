<?php

namespace App\Services\Marketing;

/**
 * Renders {{first_name}}/{{company_name}} merge tags in email template
 * subject/body text. Kept as a single shared PHP helper rather than
 * inlining str_replace() calls in Blade views — writing the literal tag
 * text inside a Blade {{ }}/{!! !!} echo breaks Blade's own compiler,
 * since it splits on the first `}}` it finds inside the echo.
 */
class MergeTagRenderer
{
    public static function render(string $text, array $vars): string
    {
        return str_replace(
            ['{{first_name}}', '{{company_name}}'],
            [$vars['first_name'] ?? '', $vars['company_name'] ?? ''],
            $text
        );
    }
}
