<?php

use App\Models\Group;
use App\Models\GroupTeacherRole;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

if (! function_exists('surahs')) {
    function surahs()
    {
        return DB::table('quran_surahs')->get()->pluck('name');
    }
}

if (! function_exists('teacher_has_group_access')) {
    function teacher_has_group_access(Student $teacher, Group $group): bool
    {
        return GroupTeacherRole::query()
            ->where('group_id', $group->id)
            ->where('student_id', $teacher->id)
            ->exists();
    }
}

if (! function_exists('teacher_can_add_to_student_group')) {
    function teacher_can_add_to_student_group(Student $teacher, Student $target): bool
    {
        $group = Group::query()->firstWhere('name', $target->group);
        if (! $group) {
            return false;
        }

        return GroupTeacherRole::query()
            ->where('group_id', $group->id)
            ->where('student_id', $teacher->id)
            ->exists();
    }
}
