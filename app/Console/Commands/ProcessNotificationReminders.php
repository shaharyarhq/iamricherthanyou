<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ProcessNotificationReminders extends Command
{
    protected $signature = 'notifications:process-reminders';

    protected $description = 'Resurface snoozed notifications whose reminder time has passed';

    public function handle(): void
    {
        $due = DB::table('notifications')
            ->whereNotNull('next_notify_at')
            ->where('next_notify_at', '<=', now())
            ->get();

        foreach ($due as $row) {
            DB::table('notifications')
                ->where('id', $row->id)
                ->update([
                    'read_at' => null, // pops back up as unread
                    'next_notify_at' => $row->notify_again_after
                        ? now()->addMinutes($row->notify_again_after)
                        : null,
                ]);
        }

        $this->info("Processed {$due->count()} reminder(s).");
    }
}
