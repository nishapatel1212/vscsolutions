<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;

class ChatSettingsController extends Controller
{
    private const WEEKDAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public function edit()
    {
        $company = CompanySetting::current();

        return view('admin_panel.settings.live_chat.edit', [
            'company' => $company,
            'weekdays' => self::WEEKDAYS,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'chat_enabled' => 'nullable|boolean',
            'chat_greeting' => 'nullable|string|max:255',
            'chat_offline_message' => 'nullable|string|max:255',
            'chat_handover_minutes' => 'required|integer|min:1|max:120',
            'chat_alert_channel' => 'required|in:sms,email,both',
            'chat_session_hours' => 'required|integer|min:1|max:720',
            'hours' => 'nullable|array',
            'hours.*.enabled' => 'nullable|boolean',
            'hours.*.open' => 'nullable|date_format:H:i',
            'hours.*.close' => 'nullable|date_format:H:i',
        ]);

        $chatHours = [];

        foreach (self::WEEKDAYS as $day) {
            $dayData = $request->input("hours.$day");

            $open = $dayData['open'] ?? null;
            $close = $dayData['close'] ?? null;

            if ($request->boolean("hours.$day.enabled") && $open && $close && $close > $open) {
                $chatHours[$day] = ['open' => $open, 'close' => $close];
            } else {
                $chatHours[$day] = null;
            }
        }

        // All-null means "no hours configured at all" — ChatService::isOnline()
        // treats that as always-online rather than always-offline.
        $hasAnyDay = collect($chatHours)->filter()->isNotEmpty();

        $company = CompanySetting::current();
        $data = [
            'chat_enabled' => $request->boolean('chat_enabled'),
            'chat_hours' => $hasAnyDay ? $chatHours : null,
            'chat_greeting' => $request->chat_greeting,
            'chat_offline_message' => $request->chat_offline_message,
            'chat_handover_minutes' => $request->chat_handover_minutes,
            'chat_alert_channel' => $request->chat_alert_channel,
            'chat_session_hours' => $request->chat_session_hours,
        ];

        if ($company->exists) {
            $company->update($data);
        } else {
            CompanySetting::create($data);
        }

        return redirect()->route('settings.live-chat.edit')->with('success', 'Live chat settings updated.');
    }
}
