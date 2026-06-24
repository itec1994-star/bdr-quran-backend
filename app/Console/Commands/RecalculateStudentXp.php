<?php

namespace App\Console\Commands;

use App\Models\Student;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RecalculateStudentXp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'students:recalculate-xp
                            {--dry-run : Run without making any changes}
                            {--student= : Recalculate XP for a specific student ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate XP for all students based on their existing records';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $studentId = $this->option('student');

        if ($isDryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
            $this->newLine();
        }

        // Get students to process
        $studentsQuery = Student::query();
        if ($studentId) {
            $studentsQuery->where('id', $studentId);
        }
        $students = $studentsQuery->get();

        if ($students->isEmpty()) {
            $this->error('No students found to process');

            return 1;
        }

        $this->info("Processing {$students->count()} student(s)...");
        $this->newLine();

        $totalStudents = $students->count();
        $processedCount = 0;
        $updatedCount = 0;
        $errorCount = 0;

        $progressBar = $this->output->createProgressBar($totalStudents);
        $progressBar->start();

        foreach ($students as $student) {
            try {
                $oldXp = $student->xp ?? 0;
                $newXp = $student->recalculateXp();
                $xpChanged = $oldXp != $newXp;

                if ($xpChanged && ! $isDryRun) {
                    DB::transaction(function () use ($student) {
                        $student->save();
                    });
                }

                if ($xpChanged) {
                    $updatedCount++;
                }

                $processedCount++;
            } catch (Exception $e) {
                $errorCount++;
                $this->newLine();
                $this->error("Error processing student {$student->id} ({$student->name}): {$e->getMessage()}");
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Display summary
        $this->info('📊 Summary:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Students', $totalStudents],
                ['Processed', $processedCount],
                ['Updated', $updatedCount],
                ['Errors', $errorCount],
                ['Skipped (no change)', $processedCount - $updatedCount],
            ]
        );

        if ($isDryRun) {
            $this->newLine();
            $this->warn('⚠️  This was a DRY RUN - no changes were made');
            $this->info('Run without --dry-run to apply changes');
        } else {
            $this->newLine();
            $this->info('✅ XP recalculation complete!');
        }

        return 0;
    }
}
