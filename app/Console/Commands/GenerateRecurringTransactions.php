<?php

namespace App\Console\Commands;

use App\Models\RecurringRule;
use Illuminate\Console\Command;

class GenerateRecurringTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transactions:generate-recurring {--dry-run : Run without actually creating transactions}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate transactions from active recurring rules that are due';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Checking for due recurring transactions...');

        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('⚠️  DRY RUN MODE - No transactions will be created');
        }

        // Get all active recurring rules that are due
        $dueRules = RecurringRule::active()
            ->due()
            ->with(['user', 'account'])
            ->get();

        if ($dueRules->isEmpty()) {
            $this->info('✅ No recurring transactions are due at this time.');
            return Command::SUCCESS;
        }

        $this->info("📋 Found {$dueRules->count()} recurring rules to process:");

        $generated = 0;
        $failed = 0;

        foreach ($dueRules as $rule) {
            $this->line('');
            $this->info("Processing: {$rule->name} (User: {$rule->user->name})");
            $this->line("  Type: {$rule->type}");
            $this->line("  Amount: {$rule->currency} {$rule->amount}");
            $this->line("  Frequency: {$rule->frequency} (every {$rule->interval})");
            $this->line("  Next Date: {$rule->next_date->format('Y-m-d')}");

            if ($dryRun) {
                $this->line("  ⏭️  Would generate transaction for {$rule->next_date->format('Y-m-d')}");
                $generated++;
                continue;
            }

            try {
                // Generate all due occurrences (in case the command wasn't run for a while)
                $count = 0;
                while ($rule->shouldGenerateNext()) {
                    $transaction = $rule->generateNextTransaction();

                    if ($transaction) {
                        $count++;
                        $rule->refresh(); // Reload to get updated next_date

                        // Safety check: don't generate more than 100 at once
                        if ($count >= 100) {
                            $this->warn("  ⚠️  Generated 100 transactions, stopping for safety");
                            break;
                        }
                    } else {
                        break;
                    }
                }

                if ($count > 0) {
                    $this->line("  ✅ Generated {$count} transaction(s)");
                    $generated += $count;
                } else {
                    $this->line("  ⏭️  No transactions generated (conditions not met)");
                }

            } catch (\Exception $e) {
                $this->error("  ❌ Failed: {$e->getMessage()}");
                $failed++;
            }
        }

        $this->line('');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->info("📊 Summary:");
        $this->info("   Total Rules Processed: {$dueRules->count()}");
        $this->info("   Transactions Generated: {$generated}");

        if ($failed > 0) {
            $this->error("   Failed: {$failed}");
        }

        if ($dryRun) {
            $this->warn('⚠️  This was a DRY RUN - no transactions were actually created');
        }

        return Command::SUCCESS;
    }
}
