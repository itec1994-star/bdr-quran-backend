<?php

namespace App\Console\Commands;

use App\Models\Student;
use DateTime;
use Illuminate\Console\Command;

class RecalculateCoins extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'coins:recalculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate coins for all students based on records from the configured start date';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Get the start date from config
        $startDate = config('student.coins_recalculation_start_date');

        // Validate date format
        if (! $this->isValidDate($startDate)) {
            $this->error("Invalid date format in config 'student.coins_recalculation_start_date': {$startDate}");
            $this->error('Please use YYYY-MM-DD format in config/student.php');

            return 1;
        }

        // Confirm before proceeding
        if (! $this->confirm("This will recalculate coins for all students based on records from {$startDate} onwards. Continue?", true)) {
            $this->info('Operation cancelled.');

            return 0;
        }

        $this->info("Starting coin recalculation from {$startDate}...");
        $this->info('(You can change this date in config/student.php)');
        $this->newLine();

        // Get all students using query builder to avoid virtual attributes
        // Student::all() adds virtual attributes (points, hifz, ramadan_data, repeat_cards)
        // which would cause errors when saving
        $students = Student::query()->get();
        $progressBar = $this->output->createProgressBar($students->count());
        $progressBar->start();

        $updatedCount = 0;

        foreach ($students as $student) {
            // Load all records for this student
            // The Student::points() method will automatically filter by the configured start date
            $student->load('records');

            // Calculate total coins using the Student::points() method
            // This ensures consistency with automatic recalculations
            $pointsData = $student->points();
            $totalCoins = $pointsData['all'];

            // Only update if coins value has changed
            if ($student->coins != $totalCoins) {
                $oldCoins = $student->coins;
                $student->coins = $totalCoins;
                $student->save();
                $updatedCount++;

                $this->newLine();
                $this->line("Updated student #{$student->id} ({$student->name}): {$oldCoins} → {$totalCoins} coins");
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info('Coin recalculation completed!');
        $this->info("Total students processed: {$students->count()}");
        $this->info("Students updated: {$updatedCount}");
        $this->info('Students unchanged: ' . ($students->count() - $updatedCount));

        return 0;
    }

    /**
     * Validate date format
     *
     * @param  string  $date
     * @return bool
     */
    private function isValidDate($date)
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);

        return $d && $d->format('Y-m-d') === $date;
    }
}
