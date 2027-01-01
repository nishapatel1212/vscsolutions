<?php

namespace App\Services\Marketing;

/**
 * Renders merge tags in email/SMS template subject/body text. Kept as a
 * single shared PHP helper rather than inlining str_replace() calls in
 * Blade views — writing a literal tag like '{{first_name}}' inside a
 * Blade {{ }}/{!! !!} echo breaks Blade's own compiler, since it splits
 * on the first '}}' it finds inside the echo.
 *
 * Supported tags: {{first_name}}, {{company_name}}, {{email}},
 * {{unsubscribe_url}}. {{name}}/{{customer_name}} are kept as aliases of
 * {{first_name}} so every template written before this module existed
 * keeps working unchanged.
 */
class MergeTagRenderer
{
    /**
     * @param array{first_name?: ?string, name?: ?string, company_name?: ?string, email?: ?string, unsubscribe_url?: ?string} $vars
     */
    public static function render(string $text, array $vars): string
    {
        $name = $vars['first_name'] ?? $vars['name'] ?? '';
        $displayName = $name !== '' ? $name : 'there';

        return strtr($text, [
            '{{first_name}}' => $displayName,
            '{{name}}' => $displayName,
            '{{customer_name}}' => $displayName,
            '{{company_name}}' => $vars['company_name'] ?? (company('company_name') ?? ''),
            '{{email}}' => $vars['email'] ?? '',
            '{{unsubscribe_url}}' => $vars['unsubscribe_url'] ?? '',
        ]);
    }
}
