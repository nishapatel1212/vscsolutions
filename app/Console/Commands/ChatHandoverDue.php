<?php

namespace App\Console\Commands;

use App\Services\Chat\ChatHandoverEngine;
use Illuminate\Console\Command;

class ChatHandoverDue extends Command
{
    /**
     * php artisan chat:handover-due
     *
     * Runs every minute via the scheduler (see app/Console/Kernel.php).
     * Converts any unanswered live chat into a Lead once staff have missed
     * the chat_handover_minutes window, or immediately if the business is
     * outside chat hours. See ChatHandoverEngine.
     */
    protected $signature = 'chat:handover-due';

    protected $description = 'Hand unanswered live chats over to Leads once the handover window has passed';

    public function handle(ChatHandoverEngine $engine): int
    {
        $results = $engine->processDue();

        if (empty($results)) {
            $this->info('No chats due for handover.');

            return self::SUCCESS;
        }

        foreach ($results as $item) {
            $this->line("Conversation #{$item['conversation']->id}: {$item['result']}");
        }

        $this->info(count($results) . ' conversation(s) handed over.');

        return self::SUCCESS;
    }
}
