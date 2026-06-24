<?php

namespace App\Http\Controllers;

use App\Models\RedaItem;
use App\Models\RedaRecord;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class RedaRecordController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request, $date)
    {
        $validator = Validator::make(['date' => $date], [
            'date' => 'required|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }
        $validated = $request->validate([
            '*' => 'required|array',
            '*.reda_item_id' => 'required|exists:reda_items,id',
            '*.count' => 'required|integer|min:1',
        ]);
        $items = $request->all();

        $student_id = auth()->user()->id;

        $this->createProgram($student_id, $date, $items);

        return response()->json(['message' => 'Reda items recorded successfully'], 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function updateDaysRecords(Request $request, $date)
    {
        $student_id = auth()->user()->id;
        $student = Student::find($student_id);
        $validator = Validator::make(['date' => $date], [
            'date' => 'required|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }
        $validated = $request->validate([
            '*' => 'required|array',
            '*.reda_item_id' => 'required|exists:reda_items,id',
            '*.count' => 'required|integer|min:1',
        ]);

        // Delete existing records for the student on the given date.
        $student->redaRecords()->where('date', $date)->delete();
        $student_id = $student->id;

        $items = $request->all();

        // Process each new record from the request
        $this->createProgram($student_id, $date, $items);

        return response()->json(['message' => 'Day records updated successfully'], 200);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroyProgram(Request $request, $date)
    {
        $student_id = auth()->user()->id;
        $student = Student::find($student_id);
        $validator = Validator::make(['date' => $date], [
            'date' => 'required|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        // Delete existing records for the student on the given date.
        $student->redaRecords()->where('date', $date)->delete();

        // Return a success response
        return response()->json(['message' => 'Record successfully deleted.'], 200);
    }

    public function createProgram($student_id, $date, $items)
    {
        foreach ($items as $item) {
            $redaItem = RedaItem::find($item['reda_item_id']);
            if (! $redaItem) {
                return response()->json(['message' => 'Invalid reda_item_id provided'], 422);
            }

            $points = $redaItem->points * $item['count'];

            RedaRecord::create([
                'student_id' => $student_id,
                'reda_item_id' => $item['reda_item_id'],
                'count' => $item['count'],
                'points' => $points,
                'date' => $date,
            ]);
        }
    }
}
