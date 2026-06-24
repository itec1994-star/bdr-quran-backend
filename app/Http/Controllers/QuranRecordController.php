<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateQuranRecordRequest;
use App\Http\Requests\UpdateQuranRecordRequest;
use App\Models\QuranRecord;
use App\Models\Student;
use App\Services\QuranRecordService;
use Illuminate\Http\Request;

class QuranRecordController extends Controller
{
    protected $quranRecordService;

    public function __construct(QuranRecordService $quranRecordService)
    {
        $this->quranRecordService = $quranRecordService;
    }

    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $studentsQuery = Student::query()->where('idle', false);
        if (isset($group)) {
            $studentsQuery->where('group', $group);
        }
        $students = $studentsQuery->get();

        //        $quranData = $this->quranData($from, $to);
        //        foreach ($students as $std) {
        //            $std['hifz'] = $quranData->firstWhere('student_id', $std->id);
        //        }

        foreach ($students as $std) {
            $std['hifz'] = $std->quranData($from, $to);
        }

        return $students->sortBy('sort_num')->values();
    }

    //    public function quranData($from, $to)
    //    {
    //        $quranRecordsQuery = QuranRecord::query()
    //            ->selectRaw('student_id, sum(new_pages) new_pages, sum(old_pages) old_pages, '
    //                . 'sum(rabt_pages) rabt_pages, sum(finish_hw) finish_hw, sum(finish_repeats_hw) finish_repeats_hw');
    //        if ($from && $to) {
    //            $quranRecordsQuery->whereBetween('date', [$from, $to]);
    //        }
    //        $quranRecordsQuery->groupBy('student_id');
    //        return $quranRecordsQuery->get();
    //    }

    public function store(CreateQuranRecordRequest $request)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();

        // Validate that the teacher can add records for each student in the batch
        foreach ($request->all() as $recordData) {
            if (empty($recordData['student_id'])) {
                continue;
            }

            $targetStudent = Student::query()->find($recordData['student_id']);
            if (! $targetStudent) {
                continue;
            }

            if (! teacher_can_add_to_student_group($teacher, $targetStudent)) {
                return response()->json([
                    'message' => 'You are not allowed to add records for this student\'s group.',
                ], 403);
            }
        }

        $this->quranRecordService->create($request->all());

        return response(['message' => 'Quran Records created successfully.'], 200);
    }

    public function show(QuranRecord $quranRecord)
    {
        return $quranRecord;
    }

    public function update(UpdateQuranRecordRequest $request, QuranRecord $quranRecord)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();
        $targetStudent = Student::query()->find($quranRecord->student_id);

        if (! teacher_can_add_to_student_group($teacher, $targetStudent)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }

        $this->quranRecordService->update($quranRecord, $request->validated());

        return response(['message' => 'Quran Record updated successfully.'], 200);
    }

    public function destroy(QuranRecord $quranRecord)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();
        $targetStudent = Student::query()->find($quranRecord->student_id);

        if (! teacher_can_add_to_student_group($teacher, $targetStudent)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }

        $this->quranRecordService->delete($quranRecord);

        return response(['message' => 'Quran Record deleted successfully.'], 200);
    }

    public function studentList(Request $request, Student $student)
    {
        $from = $request->from;
        $to = $request->to;

        $query = QuranRecord::where('student_id', $student->id);
        if (isset($from) && isset($to)) {
            $query->whereBetween('date', [$from, $to]);
        }

        return $query->get();
    }

    public function bulkDestroy(Request $request)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();

        // Validate that the teacher can delete records for each student in the batch
        $quranRecords = QuranRecord::query()->whereIn('id', $request->ids)->get();
        foreach ($quranRecords as $quranRecord) {
            $targetStudent = Student::query()->find($quranRecord->student_id);

            if (! teacher_can_add_to_student_group($teacher, $targetStudent)) {
                return response()->json([
                    'message' => 'You are not allowed to add records for this student\'s group.',
                ], 403);
            }
        }

        $this->quranRecordService->bulkDelete($request->ids);

        return response(['message' => 'Quran Records deleted successfully.'], 200);
    }

    public function calculateSinglePoints(Request $request)
    {
        if (isset($request['status']) && $request['status'] != 'accepted') {
            return 0;
        }

        $points = 0;
        $points += ($request['new_pages'] ?? 0) * 15;
        $points += ($request['old_pages'] ?? 0) * 5;

        return $points;
    }

    public function validateQuranRecordItem(Request $request)
    {
        return $request->validate([
            'student_id' => 'required',
            'new_pages' => 'numeric',
            'old_pages' => 'numeric',
            'rabt_pages' => 'numeric',
            'onlines' => 'numeric',
            'finish_hw' => 'boolean',
            'finish_repeats_hw' => 'boolean',
            'details' => '',
            'name' => 'required',
            'date' => 'date',
            'reciter_id' => 'nullable|numeric',
            'type' => 'in:normal,home',
            'status' => 'in:draft,accepted,declined',
        ]);
    }

    public function updateDraft(UpdateQuranRecordRequest $request, QuranRecord $quranRecord)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();
        $targetStudent = Student::query()->find($quranRecord->student_id);

        if (! teacher_can_add_to_student_group($teacher, $targetStudent)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }

        return $this->quranRecordService->updateDraft($quranRecord, $request->validated());
    }
}
