<?php

namespace App\Services\Marketing;

/**
 * Four branded starter designs for the "Start from a design" picker on the
 * Email Template create page. Plain, TinyMCE-editable HTML — no inline
 * layout/logo/footer here (EmailHtmlWrapper adds the branded shell and
 * logo at send time), just the body content an admin would actually want
 * to tweak: a hero heading, some text, and (where relevant) a gold CTA
 * button.
 */
class EmailTemplatePresets
{
    private const GOLD_BUTTON = 'background:#f5a623; color:#0b1f4d; padding:12px 28px; border-radius:6px; text-decoration:none; font-weight:bold; display:inline-block;';

    public static function all(): array
    {
        return [
            'seasonal_greeting' => [
                'label' => 'New Year / Seasonal Greeting',
                'subject' => 'Season\'s Greetings from {{company_name}}',
                'body' => '<h2 style="color:#0b1f4d;">Happy New Year, {{first_name}}!</h2>'
                    . '<p>From all of us at {{company_name}}, thank you for trusting us with your electrical needs this year. We wish you and your family a safe and happy New Year.</p>'
                    . '<p>If anything needs checking before the new year gets busy, we\'re just a call away.</p>',
            ],
            'special_offer' => [
                'label' => 'Special Offer',
                'subject' => 'A special offer for you, {{first_name}}',
                'body' => '<h2 style="color:#0b1f4d;">Save 10% on your next service call</h2>'
                    . '<p>Hi {{first_name}}, for a limited time we\'re offering 10% off any electrical service booked this month.</p>'
                    . '<p style="text-align:center; margin:28px 0;"><a href="#" style="' . self::GOLD_BUTTON . '">Book Now</a></p>'
                    . '<p>Mention this email when you get in touch.</p>',
            ],
            'safety_newsletter' => [
                'label' => 'Safety Tip Newsletter',
                'subject' => 'Electrical safety tip from {{company_name}}',
                'body' => '<h2 style="color:#0b1f4d;">This month\'s safety tip</h2>'
                    . '<p>Hi {{first_name}}, here\'s a quick reminder to keep your home or business safe:</p>'
                    . '<p>Test your smoke alarms monthly and replace the batteries every 12 months — it only takes a minute and could save a life.</p>'
                    . '<p>Got a question about your switchboard or wiring? Just reply to this email.</p>',
            ],
            'service_announcement' => [
                'label' => 'Service Announcement',
                'subject' => 'New service now available from {{company_name}}',
                'body' => '<h2 style="color:#0b1f4d;">Introducing EV Charger Installation</h2>'
                    . '<p>Hi {{first_name}}, we\'re excited to let you know {{company_name}} now installs home EV chargers.</p>'
                    . '<p style="text-align:center; margin:28px 0;"><a href="#" style="' . self::GOLD_BUTTON . '">Get a Quote</a></p>'
                    . '<p>Reply to this email or give us a call to find out more.</p>',
            ],
        ];
    }
}
