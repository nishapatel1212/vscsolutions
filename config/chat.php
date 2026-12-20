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

];
