<?php

namespace App\Console\Commands;

use App\Models\Repeat;
use App\Services\StudentRankingService;
use Exception;
use Illuminate\Console\Command;

class FreezeEligibleRepeats extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'repeats:freeze-eligible
                            {--dry-run : Show which repeats would be frozen without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Freeze active repeats that have exceeded their inactivity threshold';

    /**
     * Execute the console command.
     */
    public function handle(StudentRankingService $rankingService)
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
            $this->newLine();
        }

        $repeats = Repeat::where('status', 'ACTIVE')
            ->whereNotNull('last_repeat')
            ->get();

        if ($repeats->isEmpty()) {
            $this->info('No active repeats to check.');

            return 0;
        }

        $this->info("Checking {$repeats->count()} active repeat(s)...");
        $this->newLine();

        $frozenCount = 0;
        $errorCount = 0;
        $affectedStudentIds = [];

        $progressBar = $this->output->createProgressBar($repeats->count());
        $progressBar->start();

        foreach ($repeats as $repeat) {
            try {
                if ($isDryRun) {
                    // Check eligibility without freezing
                    $daysSince = now()->diffInDays($repeat->last_repeat, true);
                    $threshold = $repeat->greyThresholdDays();

                    if ($daysSince >= $threshold) {
                        $frozenCount++;
                        $affectedStudentIds[] = $repeat->student_id;
                        $this->newLine();
                        $this->line("  Would freeze: {$repeat->name} (student #{$repeat->student_id}, {$daysSince} days idle, threshold {$threshold})");
                    }
                } else {
                    $froze = $repeat->autoFreezeIfEligible(bulkMode: true);
                    if ($froze) {
                        $frozenCount++;
                        $affectedStudentIds[] = $repeat->student_id;
                    }
                }
            } catch (Exception $e) {
                $errorCount++;
                $this->newLine();
                $this->error("Error processing repeat #{$repeat->id} ({$repeat->name}): {$e->getMessage()}");
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Recalculate rankings once for all affected students
        if (! $isDryRun && $frozenCount > 0) {
            $this->info('Recalculating rankings...');
            $rankingService->recalculateAll(false);
        }

        // Summary
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Checked', $repeats->count()],
                ['Frozen', $frozenCount],
                ['Affected Students', count(array_unique($affectedStudentIds))],
                ['Errors', $errorCount],
            ]
        );

        if ($isDryRun) {
            $this->newLine();
            $this->warn('This was a DRY RUN - no changes were made');
        } elseif ($frozenCount > 0) {
            $this->info("Frozen {$frozenCount} repeat(s) and recalculated rankings.");
        } else {
            $this->info('No repeats needed freezing.');
        }

        return 0;
    }
}
