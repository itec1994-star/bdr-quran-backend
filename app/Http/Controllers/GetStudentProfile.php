<?php

namespace App\Http\Controllers;

use App\Models\Repeat;
use App\Models\Student;
use Illuminate\Http\Request;

class GetStudentProfile extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, Student $student)
    {
        $student->load('repeats.quranSurah');

        $repeatRecordsBySurah = $student
            ->repeats
            ->map(function (Repeat $repeat) {
                $repeat->autoFreezeIfEligible();
                $surahPagesCount = $repeat->quranSurah?->pages ?? $repeat->pages();

                return [
                    'surah' => $repeat->name,
                    'pages_count' => $surahPagesCount,
                    'repeats' => $repeat->active_repeats,
                    'repeated_pages_count' => $surahPagesCount * $repeat->active_repeats,
                    'points' => $repeat->active_points,
                ];
            });

        $totalRepeatedPages = $repeatRecordsBySurah->sum('repeated_pages_count');

        $newQuranPagesCount = $student->quranData()['new_pages'];
        $newQuranPagesCountNew = $student->newQuranRecords()->sum('new_pages');
        $oldQuranPagesCount = $student->quranData()['old_pages'];

        return $student->toArray() + [
            'repeatRecordsBySurah' => $repeatRecordsBySurah,
            'totalRepeatedPages' => $totalRepeatedPages,
            'oldQuranPagesCount' => $oldQuranPagesCount,
            'newQuranPagesCount' => $newQuranPagesCount,
            'newQuranPagesCountNew' => $newQuranPagesCountNew,
            'system_wide_rank' => $student->system_wide_rank,
            'group_rank' => $student->group_rank,
            'previous_system_wide_ranked_student' => $student->getPreviousSystemWideRankedStudent(),
            'next_system_wide_ranked_student' => $student->getNextSystemWideRankedStudent(),
            'previous_group_ranked_student' => $student->getPreviousGroupRankedStudent(),
            'next_group_ranked_student' => $student->getNextGroupRankedStudent(),
        ];
    }
}
