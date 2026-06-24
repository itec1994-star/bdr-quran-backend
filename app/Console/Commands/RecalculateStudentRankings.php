<?php

namespace App\Console\Commands;

use App\Services\StudentRankingService;
use Illuminate\Console\Command;

class RecalculateStudentRankings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rankings:recalculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Recalculate system-wide and group rankings for all students based on coins';

    /**
     * Execute the console command.
     */
    public function handle(StudentRankingService $rankingService)
    {
        $this->info('Starting ranking recalculation...');

        $rankingService->recalculateAll();

        $this->info('Ranking recalculation completed successfully!');

        return 0;
    }
}
