<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Student;
use App\Models\Team;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(Group $group)
    {
        return $group->teams()->withCount('students')->get();
    }

    public function store(Request $request, Group $group)
    {
        if (! teacher_has_group_access($request->user(), $group)) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $exists = $group->teams()->where('name', $data['name'])->exists();
        if ($exists) {
            return response()->json(['message' => 'اسم الفريق موجود مسبقاً في هذه المجموعة'], 409);
        }

        $team = $group->teams()->create($data);

        return response()->json($team, 201);
    }

    public function update(Request $request, Group $group, Team $team)
    {
        if (! teacher_has_group_access($request->user(), $group)) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        if ($team->group_id !== $group->id) {
            return response()->json(['message' => 'الفريق لا ينتمي لهذه المجموعة'], 404);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $exists = $group->teams()->where('name', $data['name'])->where('id', '!=', $team->id)->exists();
        if ($exists) {
            return response()->json(['message' => 'اسم الفريق موجود مسبقاً في هذه المجموعة'], 409);
        }

        $team->update($data);

        return response()->json($team);
    }

    public function destroy(Request $request, Group $group, Team $team)
    {
        if (! teacher_has_group_access($request->user(), $group)) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        if ($team->group_id !== $group->id) {
            return response()->json(['message' => 'الفريق لا ينتمي لهذه المجموعة'], 404);
        }

        $team->delete();

        return response()->json(['status' => 'ok']);
    }

    public function addMembers(Request $request, Group $group, Team $team)
    {
        if (! teacher_has_group_access($request->user(), $group)) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        if ($team->group_id !== $group->id) {
            return response()->json(['message' => 'الفريق لا ينتمي لهذه المجموعة'], 404);
        }

        $data = $request->validate([
            'student_ids' => ['required', 'array'],
            'student_ids.*' => ['integer'],
        ]);

        Student::whereIn('id', $data['student_ids'])
            ->where('group', $group->name)
            ->update(['team_id' => $team->id]);

        return response()->json(['status' => 'ok']);
    }

    public function removeMembers(Request $request, Group $group, Team $team)
    {
        if (! teacher_has_group_access($request->user(), $group)) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        if ($team->group_id !== $group->id) {
            return response()->json(['message' => 'الفريق لا ينتمي لهذه المجموعة'], 404);
        }

        $data = $request->validate([
            'student_ids' => ['required', 'array'],
            'student_ids.*' => ['integer'],
        ]);

        Student::whereIn('id', $data['student_ids'])
            ->where('team_id', $team->id)
            ->update(['team_id' => null]);

        return response()->json(['status' => 'ok']);
    }
}
