<?php

namespace App\Console\Commands;

use App\Models\Student;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateSecretCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'secrets:setup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command for generating secret codes for students';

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
     * @return mixed
     */
    public function handle()
    {
        $faker = Faker::create();
        $students = Student::all();
        foreach ($students as $std) {
            DB::table('students')->where('id', $std->id)->update([
                'secret_code' => $faker->numerify('######'),
            ]);
        }

        return 0;
    }
}
