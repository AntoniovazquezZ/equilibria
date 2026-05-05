<?php

namespace App\Console\Commands;

use App\Models\Chore;
use App\Models\User;
use Illuminate\Console\Command;

class DuplicateDailyChores extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'chores:duplicate';

    /**
     * The console command description.
     */
    protected $description = 'Duplicate daily chores for today (run at midnight)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Get all users
        $users = User::all();

        $totalCreated = 0;

        foreach ($users as $user) {
            // Get unique chore titles from yesterday (templates)
            $templates = Chore::where('user_id', $user->id)
                ->whereDate('date', $yesterday)
                ->select('title')
                ->distinct()
                ->pluck('title');

            // Check if today's chores already exist
            $existingToday = Chore::where('user_id', $user->id)
                ->whereDate('date', $today)
                ->pluck('title')
                ->toArray();

            // Create new chores for today
            foreach ($templates as $title) {
                // Skip if already exists for today
                if (in_array($title, $existingToday)) {
                    continue;
                }

                Chore::create([
                    'user_id' => $user->id,
                    'title' => $title,
                    'date' => $today,
                    'is_completed' => false,
                ]);

                $totalCreated++;
            }
        }

        $this->info("Successfully duplicated {$totalCreated} chores for today.");

        return 0;
    }
}
