<?php

namespace Database\Seeders;

use App\Models\DynamicProgram;
use App\Models\DynamicProgramAssignment;
use App\Models\DynamicProgramSubmission;
use App\Models\Group;
use App\Models\Student;
use App\Models\Team;
use Illuminate\Database\Seeder;

class TeamDemoSeeder extends Seeder
{
    public function run(): void
    {
        $groupName = 'shbbmustaqbal';
        $group = Group::where('name', $groupName)->firstOrFail();
        $students = Student::where('group', $groupName)->where('idle', false)->take(8)->get();

        if ($students->count() < 6) {
            $this->command->error("Need at least 6 students in {$groupName}");

            return;
        }

        // 1. Create a Dynamic Program
        $program = DynamicProgram::create([
            'name' => 'برنامج اختبار الفرق',
            'fields' => [
                [
                    'name' => 'قراءة القرآن',
                    'choices' => [
                        ['label' => 'لم أقرأ', 'gems' => 0],
                        ['label' => 'صفحة واحدة', 'gems' => 3],
                        ['label' => 'صفحتان', 'gems' => 5],
                        ['label' => 'ثلاث صفحات أو أكثر', 'gems' => 10],
                    ],
                ],
                [
                    'name' => 'الأذكار',
                    'choices' => [
                        ['label' => 'لم أقرأ', 'gems' => 0],
                        ['label' => 'أذكار الصباح', 'gems' => 3],
                        ['label' => 'أذكار الصباح والمساء', 'gems' => 7],
                    ],
                ],
            ],
        ]);

        // Assign group to program
        DynamicProgramAssignment::create([
            'dynamic_program_id' => $program->id,
            'group_id' => $group->id,
        ]);

        // 2. Create 2 teams
        $teamA = Team::create(['name' => 'الفريق الأحمر', 'group_id' => $group->id]);
        $teamB = Team::create(['name' => 'الفريق الأزرق', 'group_id' => $group->id]);

        // 3. Assign students: first 3 → Team A, next 3 → Team B, rest unassigned
        $studentList = $students->values();
        for ($i = 0; $i < min(3, $studentList->count()); $i++) {
            $studentList[$i]->update(['team_id' => $teamA->id]);
        }
        for ($i = 3; $i < min(6, $studentList->count()); $i++) {
            $studentList[$i]->update(['team_id' => $teamB->id]);
        }
        // students at index 6+ stay unassigned

        // 4. Create submissions (simulate 3 days of data)
        $dates = [now()->subDays(2)->format('Y-m-d'), now()->subDay()->format('Y-m-d'), now()->format('Y-m-d')];
        $gemsOptions = [0, 3, 5, 10, 0, 3, 7]; // possible gem values

        foreach ($studentList as $index => $student) {
            foreach ($dates as $di => $date) {
                // Skip some days randomly for variety
                if (($index + $di) % 4 === 0) {
                    continue;
                }

                $gems = $gemsOptions[($index * 3 + $di) % count($gemsOptions)] + $gemsOptions[($index * 5 + $di + 1) % count($gemsOptions)];

                DynamicProgramSubmission::updateOrCreate(
                    [
                        'dynamic_program_id' => $program->id,
                        'student_id' => $student->id,
                        'date' => $date,
                    ],
                    [
                        'selections' => [($index + $di) % 4, ($index + $di + 1) % 3],
                        'total_gems' => $gems,
                    ]
                );
            }
        }

        // Print summary
        $this->command->info('');
        $this->command->info('=== Demo Data Created ===');
        $this->command->info("Program: {$program->name} (id={$program->id})");
        $this->command->info("Group: {$group->name} (id={$group->id})");
        $this->command->info('');

        $this->command->info("Team A: {$teamA->name} (id={$teamA->id})");
        foreach ($studentList->take(3) as $s) {
            $total = DynamicProgramSubmission::where('dynamic_program_id', $program->id)->where('student_id', $s->id)->sum('total_gems');
            $this->command->info("  - {$s->name}: {$total} gems");
        }
        $teamATotal = DynamicProgramSubmission::where('dynamic_program_id', $program->id)
            ->whereIn('student_id', $studentList->take(3)->pluck('id'))
            ->sum('total_gems');
        $this->command->info("  TOTAL: {$teamATotal} gems");

        $this->command->info('');
        $this->command->info("Team B: {$teamB->name} (id={$teamB->id})");
        foreach ($studentList->slice(3, 3) as $s) {
            $total = DynamicProgramSubmission::where('dynamic_program_id', $program->id)->where('student_id', $s->id)->sum('total_gems');
            $this->command->info("  - {$s->name}: {$total} gems");
        }
        $teamBTotal = DynamicProgramSubmission::where('dynamic_program_id', $program->id)
            ->whereIn('student_id', $studentList->slice(3, 3)->pluck('id'))
            ->sum('total_gems');
        $this->command->info("  TOTAL: {$teamBTotal} gems");

        $this->command->info('');
        $this->command->info('Unassigned:');
        foreach ($studentList->slice(6) as $s) {
            $total = DynamicProgramSubmission::where('dynamic_program_id', $program->id)->where('student_id', $s->id)->sum('total_gems');
            $this->command->info("  - {$s->name}: {$total} gems");
        }

        $this->command->info('');
        $this->command->info('--- Test URLs ---');
        $this->command->info("Team stats API: http://localhost:9898/api/dynamic-programs/{$program->id}/team-stats?group={$groupName}");
        $this->command->info("Students API:   http://localhost:9898/api/dynamic-programs/{$program->id}/students?group={$groupName}");
        $this->command->info("Teams API:      http://localhost:9898/api/groups/{$group->id}/teams");
    }
}
