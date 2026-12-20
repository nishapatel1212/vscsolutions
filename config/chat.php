<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chat Broadcaster
    |--------------------------------------------------------------------------
    |
    | How new messages are pushed to listeners. Defaults to "polling", which
    | is a no-op — both the public widget and the admin inbox fetch new
    | messages on a short timer instead. Chosen because this app targets
    | shared hosting with no long-running process for a real WebSocket
    | server. A 'reverb' driver can be added later (see
    | App\Contracts\ChatBroadcaster) once that infrastructure exists.
    |
    */

    'broadcaster' => env('CHAT_BROADCASTER', 'polling'),

    /*
    |--------------------------------------------------------------------------
    | Widget Version Override
    |--------------------------------------------------------------------------
    |
    | Cache-busting value for the embeddable widget's JS/CSS (see
    | App\Services\Chat\ChatService::widgetVersion()). Leave unset — it
    | defaults to the widget files' own mtime, so a normal deploy needs no
    | manual bump. Only set CHAT_WIDGET_VERSION if this server's
    | filesystem mtimes aren't reliable for this (e.g. a deploy process
    | that doesn't preserve them, or a CDN that doesn't revalidate against
    | the origin's).
    |
    */

    'widget_version' => env('CHAT_WIDGET_VERSION'),

];
