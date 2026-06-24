<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\TruthTicket;
use Illuminate\Http\Request;

class TruthTicketController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $filterByDate = function ($query) use ($from, $to): void {
            $query->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            });
        };

        $query = Student::query();
        $query->when($group, function ($query) use ($group): void {
            $query->where('group', $group);
        });
        $query->with(['truthPrograms' => $filterByDate]);
        $students = $query->get();

        $customTickets = TruthTicket::query()->whereNull('truth_program_id')->get();

        $students->each(function (Student $student) use ($customTickets): void {
            $student['tickets'] = $student->truthPrograms->map(fn ($program) => $program['tickets'])->sum() + $customTickets->where('student_id', $student->id)->sum('tickets');
            $student->unsetRelation('truthPrograms');
        });

        return $students;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer',
            'tickets' => 'required|integer',
            'date' => 'required|date',
            'category' => 'required|in:spend,custom',
            'details' => 'nullable|string',
        ]);

        return TruthTicket::query()->create($validated);
    }

    public function show(TruthTicket $truthTicket)
    {
        return $truthTicket;
    }

    public function update(Request $request, TruthTicket $truthTicket)
    {
        $validated = $request->validate([
            'tickets' => 'required|integer',
            'date' => 'required|date',
            'category' => 'required|in:spend,custom',
            'details' => 'nullable|string',
        ]);

        $truthTicket->update($validated);

        return $truthTicket;
    }

    public function destroy(TruthTicket $truthTicket)
    {
        return $truthTicket->delete();
    }

    public function studentTruthTickets($studentId)
    {
        return TruthTicket::query()->where('student_id', $studentId)->get();
    }
}
