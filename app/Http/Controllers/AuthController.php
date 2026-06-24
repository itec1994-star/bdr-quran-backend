<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function loginStudent(Request $request)
    {
        $fields = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'group' => 'required|string',
        ]);

        $student = Student::where('group', $fields['group'])->where('name', $fields['username'])->first();
        if ($student && $fields['password'] == $student->secret_code) {
            $token = $student->createToken('student')->plainTextToken;
        } else {
            return response('Unauthenticated', 401);
        }

        return response()->json(['token' => $token, 'user' => $student]);
    }

    public function loginAdmin(Request $request)
    {
        $fields = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'group' => 'required|string',
        ]);

        $student = Student::where('group', $fields['group'])->where('name', $fields['username'])->first();
        if ($student && $fields['password'] == $student->secret_code) {
            if ($student->hasPermission('access_dashboard')) {
                $token = $student->createToken('student')->plainTextToken;
            } else {
                return response('Unauthorized', 403);
            }
        } else {
            return response('Unauthenticated', 401);
        }

        return response()->json(['token' => $token, 'user' => $student]);
    }
}
