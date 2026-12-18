<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendRitmeReminders extends Command
{
    protected $signature = 'ritme:send-reminders';

    protected $description = 'Generate scheduled deduplicated in-app reminders for RITME users';

    public function handle(ReminderService $reminderService): int
    {
        $totalCreated = 0;

        User::query()
            ->where('in_app_reminders', true)
            ->chunkById(100, function ($users) use ($reminderService, &$totalCreated): void {
                foreach ($users as $user) {
                    $totalCreated += $reminderService->generateForUser($user);
                }
            });

        $this->info("RITME reminders processed. New notifications created: {$totalCreated}");

        return self::SUCCESS;
    }
}
