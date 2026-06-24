<?php

namespace App\Console\Commands;

use App\Models\Record;
use Illuminate\Console\Command;

class ResetPoints extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'points:reset';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $records = Record::all();
        foreach ($records as $record) {
            if ($record->date < '2023-06-06') {
                $record->points = 0;
                $record->save();
            }
        }

        return 0;
    }
}
