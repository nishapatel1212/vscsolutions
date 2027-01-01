<?php

namespace App\Services\Marketing;

use TijsVerkoyen\CssToInlineStyles\CssToInlineStyles;

/**
 * Wraps a template's authored body HTML in a 600px, centred, table-based
 * layout with a brand header (logo) — the classic "email-safe" shell most
 * mail clients render consistently, since many still ignore <div>/flexbox/
 * grid CSS entirely. Applied at send time, not at save time, so the raw
 * HTML an admin authored in TinyMCE stays what's stored and re-editable.
 */
class EmailHtmlWrapper
{
    private const NAVY = '#0b1f4d';
    private const GOLD = '#f5a623';

    public function wrap(string $bodyHtml): string
    {
        $logoUrl = $this->absoluteLogoUrl();

        $html = <<<HTML
        <!DOCTYPE html>
        <html>
        <head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
        <body style="margin:0; padding:0; background:#f5f7fb; font-family: Arial, Helvetica, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f7fb; padding:24px 0;">
                <tr>
                    <td align="center">
                        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:8px; overflow:hidden; max-width:600px; width:100%;">
                            <tr>
                                <td style="background:{$this->navy()}; padding:20px 30px; text-align:center;">
                                    {$this->logoTag($logoUrl)}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:30px; color:#1f2937; font-size:14px; line-height:1.6;">
                                    {$bodyHtml}
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </body>
        </html>
        HTML;

        return (new CssToInlineStyles())->convert($html);
    }

    private function navy(): string
    {
        return self::NAVY;
    }

    public function goldButtonStyle(): string
    {
        return "background:" . self::GOLD . "; color:" . self::NAVY . "; padding:12px 28px; border-radius:6px; text-decoration:none; font-weight:bold; display:inline-block;";
    }

    private function logoTag(?string $logoUrl): string
    {
        if (!$logoUrl) {
            return '<span style="color:' . self::GOLD . '; font-size:20px; font-weight:bold;">' . e(company('company_name')) . '</span>';
        }

        return '<img src="' . e($logoUrl) . '" alt="' . e(company('company_name')) . '" style="max-height:40px;">';
    }

    private function absoluteLogoUrl(): ?string
    {
        $path = company('logo_dark_path') ?: company('logo_path');

        return $path ? asset($path) : null;
    }
}
