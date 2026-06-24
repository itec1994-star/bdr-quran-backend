<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateRepeatRecordRequest;
use App\Http\Requests\UpdateRepeatRecordRequest;
use App\Models\RepeatRecord;
use App\Models\Student;
use App\Services\RepeatRecordService;
use Illuminate\Http\Request;

class RepeatRecordController extends Controller
{
    protected $repeatRecordService;

    public function __construct()
    {
        $this->repeatRecordService = new RepeatRecordService;
    }

    public function index(Student $student)
    {
        return response($student['repeats'] = $student->repeatRecords(), 200);
    }

    public function store(CreateRepeatRecordRequest $repeats, Student $student)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();
        if (! teacher_can_add_to_student_group($teacher, $student)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }
        $this->repeatRecordService->create($repeats->validated(), $student->id);

        return response('success', 200);
    }

    public function show(RepeatRecord $repeatRecord)
    {
        return response($repeatRecord, 200);
    }

    public function update(UpdateRepeatRecordRequest $request, RepeatRecord $repeatRecord)
    {
        $this->repeatRecordService->update($repeatRecord, $request->validated());

        return response('success', 200);
    }

    public function destroy(RepeatRecord $repeatRecord)
    {
        $this->repeatRecordService->delete($repeatRecord);

        return response('success', 200);
    }

    public function bulkDestroy(Request $request)
    {
        $this->repeatRecordService->bulkDelete($request->ids);

        return response('success', 200);
    }
}
