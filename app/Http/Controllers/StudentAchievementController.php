<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use App\Models\Group;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentAchievementController extends Controller
{
    public function index(Student $student)
    {
        return $student->achievements;
    }

    public function store(Request $request, Student $student, Achievement $achievement)
    {
        // check number of items to attach
        $count = $request->count;

        if (! isset($count)) {
            $count = 1;
        }

        // loop over count assign object to the data
        for ($i = 0; $i < $count; $i++) {
            $student->achievements()->attach($achievement->id, [
                'created_at' => Carbon::now()->format('Y-m-d'),
                'date' => Carbon::now()->format('Y-m-d'),
                'group_name' => $student->group,
                'student_name' => $student->name,
            ]);
        }

        return response(200);
    }

    public function update(Student $student, Achievement $achievement)
    {
        if (! $student->achievements->contains($achievement)) {
            return response(404);
        }
        DB::table('student_achievement')->where('student_id', $student->id)
            ->where('achievement_id', $achievement->id)
            ->where('dirty', false)->limit(1)
            ->update(['dirty' => true, 'updated_at' => Carbon::now()->format('Y-m-d')]);

        return response(200);
    }

    public function destroy(Student $student, Achievement $achievement)
    {
        if (! $student->achievements->contains($achievement)) {
            return response(404);
        }
        DB::table('student_achievement')->where('student_id', $student->id)
            ->where('achievement_id', $achievement->id)
            ->where('dirty', false)
            ->max('date')
            ->delete();

        return response(200);
    }

    public function getGroupAchievements(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;
        // check if group is valid
        if (! in_array($group, Group::namesArray())) {
            return response(404);
        }

        // filter student_achievement table on group and date between from and to
        return Student::where('idle', false)->where('group', $group)->whereHas('achievements')->get()->map(function ($student) use ($from, $to) {
            $achievementsQuery = $student->achievements();
            if (isset($from) && isset($to)) {
                $achievementsQuery->whereBetween('date', [$from, $to]);
            }

            return $achievementsQuery->get();
        });
    }

    // temp integration function that adjust old sructured records to fit new pivot table structure
    public function adjust()
    {
        $old_data = DB::table('student_achievement_temp')->get();
        foreach ($old_data as $data) {
            for ($i = 0; $i < $data->current_count; $i++) {
                $student = Student::query()->where('id', $data->student_id)->first();
                $student->achievements()->attach($data->achievement_id, [
                    'created_at' => Carbon::parse($data->date),
                    'date' => $data->date,
                    'group_name' => $data->group_name,
                    'student_name' => $data->student_name,
                    'dirty' => false,
                ]);
            }
        }

        return response(200);
    }
}
