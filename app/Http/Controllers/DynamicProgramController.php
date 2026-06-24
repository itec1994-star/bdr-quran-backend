<?php

namespace App\Http\Controllers;

use App\Models\DynamicProgram;
use App\Models\DynamicProgramAssignment;
use App\Models\DynamicProgramSubmission;
use App\Models\Group;
use App\Models\Student;
use Illuminate\Http\Request;

class DynamicProgramController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->get('group');

        return DynamicProgram::query()
            ->when($group, function ($query) use ($group) {
                $query->whereHas('assignments.group', function ($q) use ($group) {
                    $q->where('name', $group);
                });
            })
            ->orderBy('id', 'desc')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fields' => ['nullable', 'array'],
        ]);

        return DynamicProgram::create($data);
    }

    public function show(DynamicProgram $dynamicProgram)
    {
        return $dynamicProgram;
    }

    public function update(Request $request, DynamicProgram $dynamicProgram)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'fields' => ['nullable', 'array'],
        ]);
        $dynamicProgram->update($data);

        return response()->json(['status' => 'ok']);
    }

    public function destroy(DynamicProgram $dynamicProgram)
    {
        $dynamicProgram->delete();

        return response()->json(['status' => 'ok']);
    }

    public function assignments(DynamicProgram $dynamicProgram)
    {
        $assignments = $dynamicProgram->assignments()->with('group')->get();
        $groupIds = $assignments->pluck('group_id')->toArray();
        $groupNames = $assignments->map(fn ($a) => $a->group?->name)->filter()->values()->toArray();

        return ['group_ids' => $groupIds, 'group_names' => $groupNames];
    }

    public function assign(Request $request, DynamicProgram $dynamicProgram)
    {
        $validated = $request->validate([
            'group_ids' => ['required', 'array'],
        ]);
        $ids = $validated['group_ids'];
        DynamicProgramAssignment::where('dynamic_program_id', $dynamicProgram->id)->delete();
        $numericIds = collect($ids)->filter(fn ($v) => is_numeric($v))->map(fn ($v) => (int) $v)->values()->all();
        $nameIds = collect($ids)->filter(fn ($v) => ! is_numeric($v))->values()->all();
        $groups = Group::query()
            ->when(count($numericIds) > 0, fn ($q) => $q->whereIn('id', $numericIds))
            ->when(count($nameIds) > 0, fn ($q) => $q->orWhereIn('name', $nameIds))
            ->pluck('id')
            ->toArray();
        if (count($groups) === 0) {
            return response()->json(['message' => 'لم يتم العثور على مجموعات مطابقة'], 422);
        }
        foreach ($groups as $gid) {
            DynamicProgramAssignment::create([
                'dynamic_program_id' => $dynamicProgram->id,
                'group_id' => $gid,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function students(Request $request, DynamicProgram $dynamicProgram)
    {
        $group = $request->get('group');
        $students = Student::where('idle', false)
            ->when($group, fn ($q) => $q->where('group', $group))
            ->get(['id', 'name', 'group', 'team_id']);
        $items = [];
        foreach ($students as $st) {
            $sum = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
                ->where('student_id', $st->id)
                ->sum('total_gems');
            $count = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
                ->where('student_id', $st->id)
                ->count();
            $items[] = [
                'id' => $st->id,
                'name' => $st->name,
                'group' => $st->group,
                'team_id' => $st->team_id,
                'team_name' => $st->team?->name,
                'total_gems' => (int) $sum,
                'submissions_count' => (int) $count,
            ];
        }
        usort($items, fn ($a, $b) => $b['total_gems'] <=> $a['total_gems']);
        $i = 1;
        foreach ($items as &$item) {
            $item['sort_num'] = $i++;
        }

        return $items;
    }

    public function teamStats(Request $request, DynamicProgram $dynamicProgram)
    {
        $group = $request->get('group');

        $students = Student::where('idle', false)
            ->when($group, fn ($q) => $q->where('group', $group))
            ->get(['id', 'name', 'team_id', 'group']);

        $teamMap = [];
        foreach ($students as $st) {
            $sum = (int) DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
                ->where('student_id', $st->id)
                ->sum('total_gems');

            $key = $st->team_id ?? 'unassigned';
            if (! isset($teamMap[$key])) {
                $teamMap[$key] = [
                    'team_id' => $st->team_id,
                    'team_name' => $st->team?->name,
                    'group' => $st->group,
                    'total_gems' => 0,
                    'members_count' => 0,
                    'members' => [],
                ];
            }
            $teamMap[$key]['total_gems'] += $sum;
            $teamMap[$key]['members_count']++;
            $teamMap[$key]['members'][] = [
                'id' => $st->id,
                'name' => $st->name,
                'total_gems' => $sum,
            ];
        }

        $items = array_values($teamMap);
        foreach ($items as &$team) {
            usort($team['members'], fn ($a, $b) => $b['total_gems'] <=> $a['total_gems']);
        }
        usort($items, fn ($a, $b) => $b['total_gems'] <=> $a['total_gems']);

        return $items;
    }

    public function studentSubmissions(DynamicProgram $dynamicProgram, Student $student)
    {
        $list = DynamicProgramSubmission::where('dynamic_program_id', $dynamicProgram->id)
            ->where('student_id', $student->id)
            ->orderByDesc('date')
            ->get(['id', 'date', 'selections', 'total_gems', 'created_at']);

        return [
            'count' => $list->count(),
            'list' => $list,
        ];
    }

    public function updateSubmission(Request $request, DynamicProgramSubmission $submission)
    {
        $data = $request->validate([
            'selections' => ['required', 'array'],
            'date' => ['nullable', 'date'],
        ]);

        $program = DynamicProgram::findOrFail($submission->dynamic_program_id);
        $fields = $program->fields ?? [];
        $selections = $data['selections'];

        $total = 0;
        foreach ($fields as $fi => $field) {
            $sel = $selections[$fi] ?? null;
            if ($sel === null) {
                continue;
            }
            $type = $field['type'] ?? 'single';
            if ($type === 'multi' && is_array($sel)) {
                foreach ($sel as $ci) {
                    $choice = $field['choices'][$ci] ?? null;
                    if ($choice) {
                        $total += (int) ($choice['gems'] ?? 0);
                    }
                }
            } else {
                $choice = $field['choices'][$sel] ?? null;
                if ($choice) {
                    $total += (int) ($choice['gems'] ?? 0);
                }
            }
        }

        $submission->update([
            'selections' => $selections,
            'total_gems' => $total,
            ...(! empty($data['date']) ? ['date' => $data['date']] : []),
        ]);

        return response()->json(['status' => 'ok', 'total_gems' => $total]);
    }

    public function destroySubmission(DynamicProgramSubmission $submission)
    {
        $submission->delete();

        return response()->json(['status' => 'ok']);
    }
}
