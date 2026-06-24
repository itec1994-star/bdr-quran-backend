<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

class StudentPermissionController extends Controller
{
    public function index(Student $student)
    {
        return response()->json($student->permissions()->get());
    }

    public function store(Request $request, Student $student)
    {
        $fields = $request->validate([
            'permissions' => 'required|array',
        ]);
        $student->permissions()->sync($fields['permissions']);

        return response()->json($student->permissions()->get());
    }
}
