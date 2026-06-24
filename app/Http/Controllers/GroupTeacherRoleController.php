<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Permission;
use App\Models\Student;
use Illuminate\Http\Request;

class GroupTeacherRoleController extends Controller
{
    public function index(Group $group)
    {
        return GroupTeacherRole::query()
            ->where('group_id', $group->id)
            ->with('student')
            ->get();
    }

    public function store(Request $request, Group $group)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'role' => 'nullable|string',
        ]);

        $role = $validated['role'] ?? 'assistant_teacher';

        // Rate-limiting guard: reject if more than 5 assignments were made for this group in the last minute
        $recentAssignmentsCount = GroupTeacherRole::query()
            ->where('group_id', $group->id)
            ->where('created_at', '>=', now()->subMinute())
            ->count();

        if ($recentAssignmentsCount >= 5) {
            return response()->json([
                'message' => 'Too many teacher assignments at once — please confirm this is intentional.',
            ], 429);
        }

        // Idempotency check: prevent duplicate assignment for the same group, student, and role
        $existingAssignment = GroupTeacherRole::query()
            ->where('group_id', $group->id)
            ->where('student_id', $validated['student_id'])
            ->where('role', $role)
            ->first();

        if ($existingAssignment) {
            return response()->json([
                'message' => 'This student is already assigned as a teacher with this role in this group.',
            ], 409);
        }

        $assignment = GroupTeacherRole::create([
            'group_id' => $group->id,
            'student_id' => $validated['student_id'],
            'role' => $role,
        ]);

        // Ensure student has access permission for this group
        // Note: can_add_records is now group-scoped via GroupTeacherRole, no longer attached as a global permission
        $student = Student::findOrFail($validated['student_id']);
        $accessPermission = Permission::query()->firstWhere('name', 'access_' . $group->name);
        if ($accessPermission) {
            $student->permissions()->syncWithoutDetaching([$accessPermission->id]);
        }

        return response()->json($assignment, 201);
    }

    public function destroy(Request $request, Group $group)
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'role' => 'nullable|string',
        ]);

        $deleteQuery = GroupTeacherRole::where('group_id', $group->id)
            ->where('student_id', $validated['student_id']);

        if (! empty($validated['role'])) {
            $deleteQuery->where('role', $validated['role']);
        }

        $deleteQuery->delete();

        // Detach access permission for this group if no more teaching assignments in this group
        // Note: can_add_records is now group-scoped via GroupTeacherRole, no longer managed as a global permission
        $student = Student::findOrFail($validated['student_id']);

        $hasGroupAssignments = GroupTeacherRole::query()
            ->where('group_id', $group->id)
            ->where('student_id', $student->id)
            ->exists();

        if (! $hasGroupAssignments) {
            $accessPermission = Permission::query()->firstWhere('name', 'access_' . $group->name);
            if ($accessPermission) {
                $student->permissions()->detach($accessPermission->id);
            }
        }

        return response()->json([
            'message' => 'Teacher role removed successfully.',
        ]);
    }
}
