<?php

namespace App\Services\Marketing;

use App\Models\MarketingContact;

/**
 * Australian Spam Act 2003 requires every commercial email to identify the
 * sender and offer a functional unsubscribe — this builds that footer and
 * appends it to every campaign/subscribe-confirmation email, so individual
 * templates never have to remember to include it themselves.
 */
class MarketingFooter
{
    public function render(MarketingContact $contact): string
    {
        $lines = array_filter([
            e(company('company_name')),
            e(company('abn')) ? 'ABN: ' . e(company('abn')) : null,
            e(company('phone')),
            e(company('address')),
        ]);

        $custom = trim((string) company('marketing_footer_text'));
        $unsubscribeUrl = route('marketing.unsubscribe', $contact->unsubscribe_token);

        $html = '<hr style="margin:24px 0;border:none;border-top:1px solid #ddd;">';
        $html .= '<p style="font-size:12px;color:#666;line-height:1.5;">';
        $html .= implode('<br>', $lines);

        if ($custom !== '') {
            $html .= '<br>' . nl2br(e($custom));
        }

        $html .= '<br><a href="' . $unsubscribeUrl . '">Unsubscribe</a> from these emails.';
        $html .= '</p>';

        return $html;
    }

    public function unsubscribeHeader(MarketingContact $contact): array
    {
        $url = route('marketing.unsubscribe', $contact->unsubscribe_token);

        return [
            'List-Unsubscribe' => "<{$url}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ];
    }
}
