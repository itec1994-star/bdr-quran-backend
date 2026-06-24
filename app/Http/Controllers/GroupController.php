<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Permission;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    public function index()
    {
        return Group::query()->orderBy('sort_num')->get();
    }

    public function store(Request $request)
    {
        $validated = request()->validate([
            'name' => 'required|string|max:191',
            'slug' => 'required|string|max:191',
            'sort_num' => 'nullable|integer',
            'start_day' => 'nullable|integer',
        ]);

        $group = Group::create($validated);

        $permission = Permission::query()->create([
            'name' => 'access_' . $group->name,
            'slug' => 'مجموعة ' . $group->slug,
        ]);
        $group->permissions()->attach($permission->id);
        auth()->user()->permissions()->attach($permission->id);

        return response()->json([
            'message' => 'Group created successfully.',
            'group' => $group,
        ]);
    }

    public function show(Group $group)
    {
        return $group;
    }

    public function update(Request $request, Group $group)
    {
        $validated = request()->validate([
            'name' => 'required|string|max:191',
            'slug' => 'required|string|max:191',
            'sort_num' => 'nullable|integer',
            'start_day' => 'nullable|integer',
        ]);

        DB::transaction(function () use ($group, $validated) {
            $oldName = $group->name;
            $students = Student::where('group', $group->name)->get();
            foreach ($students as $std) {
                $std->update(['group' => $validated['name']]);
            }

            $group->update($validated);

            // Update the group access permission name/slug to match the new group data
            $permission = Permission::query()->firstWhere('name', 'access_' . $oldName);
            if ($permission) {
                $permission->update([
                    'name' => 'access_' . $validated['name'],
                    'slug' => 'مجموعة ' . ($validated['slug'] ?? $validated['name']),
                ]);
            }
        });

        return response()->json([
            'message' => 'Group updated successfully.',
            'group' => $group,
        ]);
    }

    public function destroy(Request $request, Group $group)
    {
        $request->validate([
            'confirm' => 'required|string',
        ]);

        $confirm = $request->input('confirm');
        if (! in_array($confirm, [$group->name, $group->slug], true)) {
            return response()->json([
                'message' => 'Invalid confirmation value. Type the group name or the displayed slug.',
            ], 422);
        }

        if ($group->students()->exists() || $group->teacherAssignments()->exists()) {
            $studentsCount = $group->students()->count();
            $teachersCount = $group->teacherAssignments()->count();

            return response()->json([
                'message' => 'لا يمكن حذف المجموعة؛ يوجد ' . $studentsCount . ' طالبًا و ' . $teachersCount . ' مدرسًا معينًا.',
                'students_count' => $studentsCount,
                'teachers_count' => $teachersCount,
            ], 422);
        }

        DB::transaction(function () use ($group): void {
            $permission = Permission::query()->firstWhere('name', 'access_' . $group->name);
            if ($permission) {
                DB::table('student_permission')->where('permission_id', $permission->id)->delete();
                DB::table('group_permission')->where('permission_id', $permission->id)->delete();
                $permission->delete();
            }

            $group->permissions()->detach();
            $group->delete();
        });

        return response()->json([
            'message' => 'Group deleted successfully.',
        ]);
    }

    public function permissions(Group $group)
    {
        return response()->json($group->permissions()->pluck('permissions.id'));
    }

    public function syncPermissions(Request $request, Group $group)
    {
        $fields = $request->validate([
            'permissions' => 'required|array',
        ]);

        $previous = $group->permissions()->pluck('permissions.id')->toArray();
        $new = $fields['permissions'];
        $added = array_values(array_diff($new, $previous));

        // apply group permissions
        $group->permissions()->sync($new);

        // additive-only propagation to avoid removing direct per-student overrides
        if (! empty($added)) {
            $group->load('students');
            foreach ($group->students as $student) {
                $student->permissions()->syncWithoutDetaching($added);
            }
        }

        return response()->json($group->permissions);
    }

    public function teacherCandidates(Group $group)
    {
        $permissionName = 'access_' . $group->name;

        return Student::query()
            ->where('idle', false)
            ->whereHas('permissions', function ($q) use ($permissionName): void {
                $q->where('name', $permissionName);
            })
            ->orderBy('sort_num')
            ->get();
    }

    public function bulkCreateStudents(Request $request, Group $group)
    {
        $validated = $request->validate([
            'students' => 'required|array',
            'students.*.name' => 'required|string',
            'students.*.secret_code' => 'nullable|string',
        ]);

        $created = [];

        DB::transaction(function () use ($group, $validated, &$created) {
            foreach ($validated['students'] as $studentData) {
                $data = $studentData;
                $data['group'] = $group->name;
                $created[] = Student::create($data);
            }
        });

        return response()->json([
            'message' => 'Students created successfully.',
            'students' => $created,
        ], 201);
    }

    public function bulkMoveStudents(Request $request, Group $group)
    {
        $ids = $request->input('student_ids');
        if (! is_array($ids)) {
            $single = $request->input('student_id');
            if (isset($single)) {
                $ids = [$single];
            } else {
                $ids = [];
            }
        }
        $ids = array_values(array_filter(array_map('intval', (array) $ids)));
        $request->merge(['student_ids' => $ids]);
        $validated = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
        ]);

        DB::transaction(function () use ($group, $validated) {
            $students = Student::whereIn('id', $validated['student_ids'])->get();
            foreach ($students as $student) {
                $student->update(['group' => $group->name]);
            }
        });

        return response()->json([
            'message' => 'Students moved successfully.',
        ]);
    }

    public function bulkDeleteStudents(Request $request, Group $group)
    {
        $validated = $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'integer|exists:students,id',
            'confirm' => 'required|string',
        ]);

        if (strtoupper(trim($validated['confirm'])) !== 'DELETE') {
            return response()->json([
                'message' => 'Invalid confirmation value.',
            ], 422);
        }

        DB::transaction(function () use ($group, $validated) {
            $students = Student::whereIn('id', $validated['student_ids'])
                ->where('group', $group->name)
                ->get();

            foreach ($students as $student) {
                $student->delete();
            }
        });

        return response()->json([
            'message' => 'Students deleted successfully.',
        ]);
    }
}
