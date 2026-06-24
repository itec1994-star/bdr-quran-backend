<?php

namespace App\Console\Commands;

use App\Models\Group;
use App\Models\Permission;
use App\Models\Student;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateSuperUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create-superuser
        {--name= : The super user name (admin login username)}
        {--group= : The group name to create / use}
        {--password= : The secret code used as the login password (random 6 digits if omitted)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a super user (admin) with all permissions and a group so the admin can log in and fill data';

    /**
     * Global (non group-scoped) permissions and their Arabic labels.
     *
     * @var array<string, string>
     */
    private array $globalPermissions = [
        'access_dashboard' => 'الوصول إلى لوحة التحكم',
        'can_add_records' => 'إضافة سجلات',
        'access_centralized_entry' => 'الدخول المركزي',
        'access_points_management' => 'إدارة النقاط',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Super user name', 'admin');
        $groupName = $this->option('group') ?: $this->ask('Group name', 'admins');
        $password = $this->option('password') ?: Faker::create()->numerify('######');

        DB::transaction(function () use ($name, $groupName, $password): void {
            // 1. Ensure the global permissions exist.
            foreach ($this->globalPermissions as $permName => $slug) {
                Permission::query()->firstOrCreate(['name' => $permName], ['slug' => $slug]);
            }

            // 2. Ensure the group exists.
            $group = Group::query()->firstOrCreate(
                ['name' => $groupName],
                ['slug' => $groupName, 'sort_num' => 1],
            );

            // 3. Ensure the group-scoped access permission exists and is linked to the group.
            $groupPermission = Permission::query()->firstOrCreate(
                ['name' => 'access_' . $group->name],
                ['slug' => 'مجموعة ' . $group->slug],
            );
            $group->permissions()->syncWithoutDetaching([$groupPermission->id]);

            // 4. Create (or update) the super user student in that group.
            $student = Student::query()->updateOrCreate(
                ['name' => $name, 'group' => $group->name],
                ['secret_code' => $password, 'sort_num' => 1, 'idle' => false],
            );

            // 5. Attach every permission to the super user.
            $student->permissions()->sync(Permission::query()->pluck('id'));

            $this->info('Super user ready.');
            $this->table(
                ['Field', 'Value'],
                [
                    ['Username', $student->name],
                    ['Group', $group->name],
                    ['Password (secret_code)', $password],
                    ['Permissions', $student->permissions()->count()],
                ],
            );
        });

        $this->line('');
        $this->info('Log in at the admin panel with the username, group and password above.');

        return self::SUCCESS;
    }
}
