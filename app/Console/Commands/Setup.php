<?php

namespace App\Console\Commands;

use App\Models\Group;
use App\Models\Student;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;

class Setup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'project:setup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup project, erase all the data and run migrations';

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
        Artisan::call('key:generate');
        if (App::environment('production')) {
            $this->alert('Application In Production!');
        } else {
            $this->info('You are in local environment, this will generate fake data');
        }

        $this->warn('ALL DATA WILL BE ERASED');
        $continue = $this->confirm('Continue?');
        if (! $continue) {
            return 0;
        }

        Artisan::call('migrate:fresh', ['--force' => true]);

        if (App::environment('production')) {
            $this->info('Create first student');
            $name = $this->ask('Student name');
            $this->info($name);
            $group = $this->ask('Group name');
            $secretCode = $this->ask('Secret code (empty input will generate 6-digit number)');
            if (empty($secretCode)) {
                $secretCode = Faker::create()->numerify('######');
            }
            $student = Student::query()->create([
                'name' => $name,
                'group' => $group,
                'secret_code' => $secretCode,
                'sort_num' => 1,
            ]);
            Group::query()->create([
                'name' => $group,
                'sort_num' => 1,
            ]);

            Artisan::call('db:seed', ['--force' => true]);

            $student->permissions()->attach([1, 2, 3]);
        } else {
            Artisan::call('db:seed');
        }

        return 0;
    }
}
