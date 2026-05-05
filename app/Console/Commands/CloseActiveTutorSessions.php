<?php

namespace App\Console\Commands;

use App\Models\TutorSession;
use Illuminate\Console\Command;

class CloseActiveTutorSessions extends Command
{
    protected $signature = 'tutor:close-sessions {--user= : Close sessions for specific user ID}';

    protected $description = 'Close all active English Tutor sessions';

    public function handle()
    {
        $query = TutorSession::whereNull('ended_at');

        if ($userId = $this->option('user')) {
            $query->where('user_id', $userId);
        }

        $count = $query->count();

        if ($count === 0) {
            $this->info('No active sessions found.');
            return 0;
        }

        if (!$this->confirm("Close {$count} active session(s)?", true)) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $query->update([
            'ended_at' => now(),
            'end_reason' => 'admin_closed',
            'duration_seconds' => \DB::raw('TIMESTAMPDIFF(SECOND, started_at, NOW())'),
        ]);

        $this->info("Successfully closed {$count} session(s).");

        return 0;
    }
}
