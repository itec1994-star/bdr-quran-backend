<?php

namespace App\Http\Controllers;

use App\Models\Promise;
use App\Models\Student;
use Illuminate\Http\Request;

class PromiseController extends Controller
{
    public function index(Student $student)
    {
        $promises = $student->promises()->with('promiseDones')->get();

        // send checked items count
        $promises->each(function ($promise): void {
            $promise->checked_items_count = $promise->promiseDones()->count();
        });

        return response()->json($promises);
    }

    public function store(Request $request, Student $student)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'start_date' => 'required|date',
        ]);

        return $student->promises()->create($validated);
    }

    public function show(Student $student, Promise $promise)
    {
        return $promise;
    }

    public function update(Request $request, Student $student, Promise $promise)
    {
        $validated = $request->validate([
            'content' => 'required|string',
            'start_date' => 'required|date',
        ]);

        return $promise->update($validated);
    }

    public function destroy(Student $student, Promise $promise)
    {
        return $promise->delete();
    }

    public function listCheckedItems(Student $student, Promise $promise)
    {
        $checkedItems = $promise->promiseDones()->orderBy('date', 'desc')->get();

        return response()->json($checkedItems);
    }

    public function checkPromise(Request $request, Student $student, Promise $promise)
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $alreadyExists = $promise->promiseDones()
            ->where('date', $validated['date'])
            ->exists();

        if (! $alreadyExists) {
            $promise->promiseDones()->create($validated);
        }

        return $this->index($student);
    }

    public function uncheckPromise(Request $request, Student $student, Promise $promise)
    {
        $validated = $request->validate([
            'date' => 'required|date',
        ]);
        $promise->promiseDones()
            ->where('date', $validated['date'])
            ->delete();

        return $this->index($student);
    }

    public function listStudents(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $studentsQuery = Student::query()->where('idle', false);

        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }

        // Load promises with their done counts
        $studentsQuery->with(['promises' => function ($query) use ($from, $to): void {
            $query->withCount(['promiseDones' => function ($query) use ($from, $to): void {
                if ($from && $to) {
                    $query->whereBetween('date', [$from, $to]);
                }
            }]);
        }]);

        $students = $studentsQuery->get();

        // Transform the response to include promise statistics
        $students = $students->map(function ($student) {
            $promises = $student->promises->map(fn ($promise) => [
                'id' => $promise->id,
                'content' => $promise->content,
                'start_date' => $promise->start_date,
                'done_count' => $promise->promise_dones_count,
                'completion_rate' => $promise->promise_dones_count > 0 ? 100 : 0,
            ]);

            return [
                'id' => $student->id,
                'name' => $student->name,
                'group' => $student->group,
                'promises' => $promises,
            ];
        });

        return response()->json($students);
    }
}
