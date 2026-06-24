<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Student;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $studentsQuery = Student::query();
        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }
        $studentsQuery->with(['permissions']);
        $studentsQuery->withSum(['records' => function ($query) use ($from, $to): void {
            $query->when(isset($from) && isset($to), function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            });
        }], 'points');
        $students = $studentsQuery->get();

        $students->each(function ($student): void {
            $student['permissions'] = $student->permissions()->pluck('permissions.id');
            $student['scoped_permissions'] = $student->scopedPermissions();
        });

        return $students->sortBy('sort_num')->values();
    }

    public function store(Request $request)
    {
        $validated = $this->validateStudent();
        $this->uploadImage($request, $validated);
        $std = Student::create($validated);

        return response()->json([
            'message' => 'Student added successfully.',
            'student' => $std,
        ]);
    }

    public function show(Student $student)
    {
        $student['points'] = $student->pointsBetween();
        $student['achievements'] = $student->achievementsCurrentCount();
        $student['permissions'] = $student->permissions()->pluck('permissions.id');
        $student['scoped_permissions'] = $student->scopedPermissions();
        $student['ramadan_properties'] = $student->ramadanProperties;
        $student['online_availability_slots'] = $student->onlineAvailabilitySlots;
        $student['teaching_groups'] = $student->teachingGroups;

        return response()->json($student);
    }

    public function update(Request $request, Student $student)
    {
        $validated = $this->validateStudent();
        // $this->uploadImage($request, $validated);
        $student->update($validated);

        return response()->json([
            'message' => 'Student updated successfully.',
            'student' => $student,
        ]);
    }

    public function destroy(Student $student)
    {
        $student->delete();

        return response()->json([
            'message' => 'Student deleted successfully.',
            'student' => $student,
        ]);
    }

    public function lookup(Request $request)
    {
        $group = $request->group;

        $studentsQuery = Student::query()->where('idle', false);
        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }

        return $studentsQuery->get(['id', 'name', 'group']);
    }

    public function validateStudent()
    {
        return request()->validate([
            'name' => 'required|min:3|max:255',
            'secret_code' => 'required|min:3|max:6',
            'group' => [
                'required',
                Rule::in(Group::namesArray()),
            ],
            // 'image' => 'image|mimes:jpeg,png,jpg,gif,svg|max:512',
            'sort_num' => 'numeric',
            'idle' => 'boolean',
            'seventh_rule_flag' => 'boolean',
            'on_ijaza' => 'boolean',
            'phone' => 'phone:AUTO|nullable',
        ]);
    }

    public function uploadImage(Request $request, &$validated)
    {
        if ($request->image) {
            $imageName = $request->name . '-' . $request->group . '.' . $request->image->extension();
            $request->image->move(public_path('images/students'), $imageName);
            $validated['image'] = '/images/students' . '/' . $imageName;
        }
    }

    public function repeatSurah(Student $student)
    {
        $surahId = request('surah');

        return response($student->repeatRecordsBySurah($surahId), 200);
    }

    public function getStudentLogs(Student $student)
    {
        $result = collect([]);

        $from = request('from', Carbon::now()->subDays(120)->toDateTimeString());
        $to = request('to', Carbon::now()->toDateTimeString());

        $repeatRecords = $student->repeatRecords();
        $old = $repeatRecords->where('date', '<', '2022-06-06')->pluck('repeat_id')->unique();
        foreach ($repeatRecords->whereBetween('date', [$from, $to]) as $value) {
            $value['state'] = $old->contains($value->repeat_id) ? 'n' : 's';
            $result->push([
                'type' => 'repeat',
                'name' => $value->name,
                'additional_info' => $value,
                'date' => $value->date,
            ]);
        }

        $quranRecords = $student->quranRecords();
        foreach ($quranRecords->whereBetween('date', [$from, $to]) as $value) {
            $result->push([
                'type' => 'hifz',
                'name' => $value->name,
                'additional_info' => $value,
                'date' => $value->date,
            ]);
        }

        $accepted = $quranRecords->where('status', 'accepted')
            ->sortBy([
                ['date', 'desc'],
                ['created_at', 'desc'],
            ])->values();

        try {
            $surah = $accepted->first()->name;
            $pages = 0;
            $i = 0;
            do {
                $pages += $accepted[$i]['new_pages'];
                $start = $accepted[$i]['date'];
                $i++;
            } while ($accepted[$i]['name'] == $surah);
            $current = ['surah' => $surah, 'pages' => $pages, 'start' => $start];
        } catch (Exception) {
            $current = ['surah' => 'لا يوجد', 'pages' => 0, 'start' => ''];
        }

        return [
            'current' => $current,
            'data' => $result->sortBy([
                ['date', 'desc'],
                ['additional_info.created_at', 'desc'],
            ])->values(),
        ];
    }

    public function getStudentRedaInfo(Student $student, Request $request)
    {
        $request->validate([
            'startDate' => 'date',
            'endDate' => 'date|after_or_equal:start_date',
        ]);
        $startDate = $request['startDate'];
        $endDate = $request['endDate'];
        $info = $student->getRedaInfo($startDate, $endDate);

        return $info;
    }

    public function setOnlineAvailability(Student $student, Request $request)
    {
        $request->validate([
            'slots' => 'required|array',
            'slots.*.day_of_week' => 'required|integer|between:0,6',
            'slots.*.start_time' => 'required|date_format:H:i',
            'slots.*.end_time' => 'required|date_format:H:i|after:slots.*.start_time',
        ]);

        $student->onlineAvailabilitySlots()->delete();
        $student->onlineAvailabilitySlots()->createMany($request->slots);

        return response()->json([
            'message' => 'Online availability slots set successfully.',
        ]);
    }

    public function getAvailableStudentsInTime(Request $request)
    {
        $request->validate([
            'day_of_week' => 'required|integer|between:0,6',
            'start_time' => 'nullable|date_format:H:i',
        ]);

        $dayOfWeek = $request->day_of_week;
        $startTime = $request->start_time;

        $students = Student::with(['onlineAvailabilitySlots' => function ($query) use ($dayOfWeek, $startTime): void {
            $query->where('day_of_week', $dayOfWeek);
            if ($startTime) {
                $query->where('start_time', '<=', $startTime)
                    ->where('end_time', '>', $startTime);
            }
        }])->whereHas('onlineAvailabilitySlots', function ($query) use ($dayOfWeek, $startTime): void {
            $query->where('day_of_week', $dayOfWeek);
            if ($startTime) {
                $query->where('start_time', '<=', $startTime)
                    ->where('end_time', '>', $startTime);
            }
        })->get();

        return response()->json($students);
    }
}
