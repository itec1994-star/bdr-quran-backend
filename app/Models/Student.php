<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Override;

/**
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Group> $teachingGroups
 */
class Student extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = [];

    protected $casts = [
        'xp' => 'float',
    ];

    #[Override]
    public static function all($columns = [])
    {
        $students = Student::where('idle', false)->get();
        foreach ($students as $std) {
            $std['points'] = $std->points();
            $std['hifz'] = $std->quranData();
            $std['ramadan_data'] = $std->ramadanData();
            $std['repeat_cards'] = $std->repeatCards();
        }

        return $students->sortByDesc('points')->values();
    }

    /**
     * Boot the model and register event listeners
     */
    protected static function booted()
    {
        // Handle student updates (idle status change, group change)
        static::updated(function ($student) {
            DB::transaction(function () use ($student) {
                $oldGroup = $student->getOriginal('group');
                $oldIdle = $student->getOriginal('idle');

                // If idle status changed
                if ($oldIdle !== $student->idle) {
                    // Recalculate all rankings WITHOUT rewards
                    // This is a structural change, not an achievement
                    $rankingService = app(\App\Services\StudentRankingService::class);
                    $rankingService->recalculateAll(false);
                }
                // If group changed (and idle status didn't change)
                elseif ($oldGroup !== $student->group) {
                    // Clear team assignment since teams are group-scoped
                    if ($student->team_id !== null) {
                        $student->updateQuietly(['team_id' => null]);
                    }

                    $rankingService = app(\App\Services\StudentRankingService::class);

                    // Recalculate old group rankings
                    $rankingService->recalculateGroupRankForGroup($oldGroup);

                    // Recalculate new group rankings
                    $rankingService->recalculateGroupRankForGroup($student->group);

                    // Recalculate system-wide rank for this student WITHOUT rewards
                    if (! $student->idle) {
                        $rankingService->recalculateForStudent($student->id, false);
                    }
                }
            });
        });

        // Handle student deletion
        static::deleted(function ($student) {
            DB::transaction(function () {
                // Recalculate all rankings WITHOUT rewards
                // This is a structural change, not an achievement
                $rankingService = app(\App\Services\StudentRankingService::class);
                $rankingService->recalculateAll(false);
            });
        });
    }

    /**
     * @return BelongsToMany<Permission>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'student_permission');
    }

    public function hasPermission(string $permissionName)
    {
        return $this->allPermissions()->where('name', $permissionName)->isNotEmpty();
    }

    public function allPermissions()
    {
        $direct = $this->permissions()->get();

        $groupPermissions = $this->groupModel
            ? $this->groupModel->permissions()->get()
            : collect();

        return $direct->merge($groupPermissions)->unique('id');
    }

    /**
     * Get the group that the student belongs to
     */
    /**
     * @return BelongsTo<Group, Student>
     */
    public function groupModel(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group', 'name');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function records()
    {
        return $this->hasMany(Record::class);
    }

    /**
     * Recalculate XP from the records table using SUM.
     * Excludes bonus, redemption, rank_improvement, rank_penalty categories.
     * Floors at 0 to prevent negative XP.
     * Does NOT call save() — caller is responsible.
     */
    public function recalculateXp(): float
    {
        $xp = (float) $this->records()
            ->whereNotIn('category', ['bonus', 'redemption', 'rank_improvement', 'rank_penalty'])
            ->sum('xp_points');

        $this->xp = max(0, round($xp, 2));

        return $this->xp;
    }

    public function teachingAssignments()
    {
        return $this->hasMany(GroupTeacherRole::class);
    }

    public function teachingGroups()
    {
        return $this->belongsToMany(Group::class, 'group_teacher_roles')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Get group-scoped permissions derived from teaching assignments.
     * Returns a collection of [{permission, group}] for permissions that are group-scoped
     * (e.g. can_add_records is scoped to the groups where the student holds a teacher role).
     */
    public function scopedPermissions(): \Illuminate\Support\Collection
    {
        return $this->teachingGroups->map(function (Group $group) {
            return [
                'permission' => 'can_add_records',
                'group' => $group->name,
            ];
        })->values();
    }

    public function recordsBetween($from, $to)
    {
        // return Record::where('student_id', $this->id)->where('date', '>', $date)->orderByDesc('date')->get();
        if (isset($from) && isset($to)) {
            return Record::where('student_id', $this->id)->whereBetween('date', [$from, $to])->orderByDesc('date')->get();
        }

        return Record::where('student_id', $this->id)->orderByDesc('date')->get();
    }

    public function pointsBetween($from = null, $to = null)
    {
        $points = 0;
        $quran = 0;
        $reading = 0;
        $skills = 0;
        $program = 0;
        $bonus = 0;
        $recordsArr = $this->recordsBetween($from, $to);
        foreach ($recordsArr as $record) {
            $points += $record->points;
            switch ($record->category) {
                case 'quran':
                    $quran += $record->points;
                    break;
                case 'reading':
                    $reading += $record->points;
                    break;
                case 'skills':
                    $skills += $record->points;
                    break;
                case 'program':
                    $program += $record->points;
                    break;
                case 'bonus':
                    $bonus += $record->points;
                    break;
                default:
                    break;
            }
        }

        return [
            'quran' => $quran,
            'reading' => $reading,
            'skills' => $skills,
            'program' => $program,
            'bonus' => $bonus,
            'all' => $points,
        ];
    }

    public function points()
    {
        $points = 0;
        $quran = 0;
        $reading = 0;
        $skills = 0;
        $program = 0;
        $bonus = 0;

        // Get the configured start date for coin calculations
        $startDate = config('student.coins_recalculation_start_date');

        foreach ($this->records as $record) {
            // Skip records before the configured start date
            if ($startDate && $record->date < $startDate) {
                continue;
            }

            $points += $record->points;
            switch ($record->category) {
                case 'quran':
                    $quran += $record->points;
                    break;
                case 'reading':
                    $reading += $record->points;
                    break;
                case 'skills':
                    $skills += $record->points;
                    break;
                case 'program':
                    $program += $record->points;
                    break;
                case 'bonus':
                    $bonus += $record->points;
                    break;
                default:
                    break;
            }
        }

        return [
            'quran' => $quran,
            'reading' => $reading,
            'skills' => $skills,
            'program' => $program,
            'bonus' => $bonus,
            'all' => $points,
        ];
    }

    public function programs($day = null)
    {
        if ($day == 'today') {
            $today = Carbon::today('Asia/Damascus')->format('Y-m-d');

            return $this->hasMany(Program::class)->where('date', $today)->get();
        } elseif ($day == 'yesterday') {
            $yesterday = Carbon::yesterday('Asia/Damascus')->format('Y-m-d');

            return $this->hasMany(Program::class)->where('date', $yesterday)->get();
        } elseif ($day == 'first_10') {
            $from = new Carbon('2022-04-02');
            $to = new Carbon('2022-04-11');

            return $this->hasMany(Program::class)->whereBetween('date', [$from, $to])->get();
        } elseif ($day == 'second_10') {
            $from = new Carbon('2022-04-12');
            $to = new Carbon('2022-04-21');

            return $this->hasMany(Program::class)->whereBetween('date', [$from, $to])->get();
        } elseif ($day == 'last_10') {
            $from = new Carbon('2022-04-22');
            $to = new Carbon('2022-04-31');

            return $this->hasMany(Program::class)->whereBetween('date', [$from, $to])->get();
        } else {
            return $this->hasMany(Program::class)->get();
        }

    }

    public function fillTodayProgram()
    {
        $yesterday = Carbon::today('Asia/Damascus')->format('Y-m-d');
        $program = Program::where('student_id', $this->id)->where('date', $yesterday)->get();

        return (bool) count($program);
    }

    public function fillYesterdayProgram()
    {
        $yesterday = Carbon::yesterday('Asia/Damascus')->format('Y-m-d');
        $program = Program::where('student_id', $this->id)->where('date', $yesterday)->get();

        return (bool) count($program);
    }

    public function averageMark()
    {
        $programs = $this->programs();
        $total = 0;
        foreach ($programs as $program) {
            $total += $program->mark;
        }
        if (count($programs)) {
            return ceil(($total / count($programs)));
        }

        return 0;
    }

    public function yesterdayMark()
    {
        $yesterday = Carbon::yesterday('Asia/Damascus')->format('Y-m-d');
        $program = Program::where('student_id', $this->id)->where('date', $yesterday)->first();
        if ($program) {
            return round(($program->mark));
        }

        return 0;
    }

    public function averageMarkByPrograms($programs)
    {
        $total = 0;
        foreach ($programs as $program) {
            $total += $program->mark;
        }
        if (count($programs)) {
            return ceil(($total / count($programs)));
        }

        return 0;
    }

    public function ramadanData($day = null)
    {
        $data = [
            'program_count' => 0,
            'tilawe' => 0,
            'tilawe_m' => 0,
            'tahlil' => 0,
            'hifz' => 0,
            'traweh_full' => 0,
            'tahjd_hours' => 0,
            'e_siam' => 0,
            'zikr' => 0,
            'mkoth' => 0,
            'mkoth_doha' => 0,
            'doha' => 0,
            'traweh' => 0,
            'new_pages' => 0,
            'tikrar_pages' => 0,
            'fraed' => 0,
        ];
        $programs = $this->programs($day);
        foreach ($programs as $program) {
            $data['program_count'] += 1;
            $data['tilawe'] += $program->tilawe;
            $data['tilawe_m'] += $program->tilawe_m;
            $data['tahlil'] += $program->tahlil;
            $data['hifz'] += $program->hifz;
            $data['tikrar_pages'] += $program->tikrar_pages;
            $data['new_pages'] += $program->new_pages;
            $data['tahjd_hours'] += $program->tahjd_hours;
            $data['fraed'] += $program->fraed;
            $data['zikr'] += $program->zikr ? 1 : 0;
            $data['mkoth'] += $program->mkoth ? 1 : 0;
            $data['mkoth_doha'] += $program->mkoth_doha ? 1 : 0;
            $data['doha'] += $program->doha ? 1 : 0;
            if ($program['traweh'] == 20) {
                $data['traweh_full'] += $program['traweh_full'] ? 1 : 0;
                $data['traweh']++;
            }
            switch ($program['e_siam']) {
                case '100%':
                    $data['e_siam'] += 100;
                    break;
                case '-30':
                    $data['e_siam'] += 75;
                    break;
                case '-60':
                    $data['e_siam'] += 50;
                    break;
                case '-120':
                    $data['e_siam'] += 25;
                    break;
            }
        }
        $data['e_siam'] = count($programs) ? $data['e_siam'] / count($programs) : 0;
        $data['average_mark'] = $this->averageMarkByPrograms($programs);

        return $data;
    }

    public function quranData($from = null, $to = null)
    {
        $data = [
            'new_pages' => 0,
            'old_pages' => 0,
            'repeat_pages' => 0,
            'rabt_pages' => 0,
            'finish_hw' => 0,
            'finish_repeats_hw' => 0,
        ];

        $records = $this->quranRecords($from, $to)->where('status', 'accepted');

        foreach ($records as $record) {
            $data['new_pages'] += $record->new_pages;
            $data['old_pages'] += $record->old_pages;
            $data['repeat_pages'] += $record->repeat_pages;
            $data['rabt_pages'] += $record->rabt_pages;
            $data['finish_hw'] += $record['finish_hw'] ? 1 : 0;
            $data['finish_repeats_hw'] += $record['finish_repeats_hw'] ? 1 : 0;
        }

        return $data;
    }

    public function newQuranRecords(): HasMany
    {
        return $this->hasMany(QuranRecord::class)
            ->whereNotIn('name', function ($query) {
                $query->select('name')
                    ->from('repeat_records')
                    ->where('student_id', $this->id);
            })
            ->where('status', 'accepted');
    }

    public function quranRecordsRelation(): HasMany
    {
        return $this->hasMany(QuranRecord::class);
    }

    public function quranRecords($from = null, $to = null)
    {
        if ($from && $to) {
            return $this->hasMany(QuranRecord::class)->whereBetween('date', [$from, $to])->get();
        }

        return $this->hasMany(QuranRecord::class)->get();
    }

    public function repeats()
    {
        return $this->hasMany(Repeat::class);
    }

    public function repeatPagesCount()
    {
        $repeatSurahsNames = $this->repeats()
            ->where('status', 'ACTIVE')
            ->whereDate('last_repeat', '>=', '2022-01-01')
            ->pluck('name');

        return Repeat::surahsPages($repeatSurahsNames);
    }

    public function repeatCards($returnPagesCount = false)
    {
        $repeats = $this->repeats()->get();

        $pages = $this->repeatPagesCount();
        $daysFactor = $pages >= 160 ? 2 : 1;

        $repeat_cards = [
            'success' => 0,
            'warning' => 0,
            'error' => 0,
            'black' => 0,
            'gray' => 0,
        ];

        foreach ($repeats as $repeat) {
            $repeat->autoFreezeIfEligible();
            $currentColor = $repeat->currentColor($daysFactor);
            if ($returnPagesCount) {
                $repeat_cards[$currentColor] += $repeat->pages();
            } else {
                $repeat_cards[$currentColor] += 1;
            }
        }

        return $repeat_cards;
    }

    public function repeatsWithColors()
    {
        $repeats = $this->repeats()->get()->sortBy('surah_index')->values();

        // check if pages count is more than 160
        // then number of days to change color is duplicated
        $daysFactor = $this->repeatPagesCount() >= 160 ? 2 : 1;

        $repeats->map(function ($repeat) use ($daysFactor) {
            $repeat->autoFreezeIfEligible();
            $repeat->color = $repeat->currentColor($daysFactor);

            $daysRemaining = $repeat->remainingDaysBeforeColorChange($daysFactor);

            if ($daysRemaining > 0) {
                $repeat->days_remaining = $daysRemaining;
            }

            return $repeat;
        });

        return $repeats;
    }

    public function repeatRecords($from = null, $to = null)
    {
        $repeats = $this->hasMany(Repeat::class)->get();
        $repeatsRecords = [];
        foreach ($repeats as $r) {
            if ($from && $to) {
                $repeatsRecords[] = $r->repeatRecords()
                    ->whereBetween('date', [$from, $to])
                    ->get();
            } else {
                $repeatsRecords[] = $r->repeatRecords()->get();
            }
        }

        $final = collect([]);
        foreach ($repeatsRecords as $value) {
            foreach ($value as $el) {
                $final->push($el);
            }
        }

        return $final;
    }

    public function repeatRecordsBySurah($surahId)
    {
        $repeats = $this->repeats()->get();

        $name = DB::table('quran_surahs')->where('id', $surahId)->first()->name;
        $repeatsRecords = [];
        foreach ($repeats as $r) {
            $repeatsRecords[] = $r->repeatRecords()
                ->where('name', $name)
                ->get();
        }

        $final = [];
        foreach ($repeatsRecords as $value) {
            foreach ($value as $el) {
                $final[] = $el;
            }
        }

        return $final;
    }

    public function achievements()
    {
        return $this->belongsToMany(Achievement::class, 'student_achievement', 'student_id', 'achievement_id')
            ->withPivot('date', 'group_name', 'student_name')
            ->where('dirty', false);
    }

    public function achievementCount($type)
    {
        return $this->achievements()->where('type', $type);
    }

    public function achievementsCurrentCount()
    {
        $achievements = ['bronze' => 0, 'silver' => 0, 'gold' => 0, 'platinum' => 0];

        foreach ($achievements as $key => $value) {
            $achievements[$key] = $this->achievementCount($key)->count();
        }

        return $achievements;
    }

    public function achievementsBetween($start, $end)
    {
        return $this->achievements()->whereBetween('date', [$start, $end])->get();
    }

    public function normalPrograms()
    {
        return $this->hasMany(NormalProgram::class);
    }

    public function salahNabis()
    {
        return $this->hasMany(SalahNabi::class);
    }

    public function silaPrograms()
    {
        return $this->hasMany(SilaProgram::class);
    }

    public function ramadanPrograms()
    {
        return $this->hasMany(RamadanProgram::class);
    }

    public function ramadanProperties()
    {
        return $this->hasOne(RamadanStudentProperties::class);
    }

    public function truthPrograms()
    {
        return $this->hasMany(TruthProgram::class);
    }

    public function truthTickets()
    {
        return $this->hasMany(TruthTicket::class);
    }

    // relation with redaRecord
    public function redaRecords()
    {
        return $this->hasMany(RedaRecord::class);
    }

    public function getRedaInfo($startDate = null, $endDate = null)
    {
        $records = $this->redaRecords();

        // Apply date range if specified
        if ($startDate && $endDate) {
            $records = $records->whereBetween('date', [$startDate, $endDate]);
        }
        $rawActualRecords = $records->with('redaItem')->get()->groupBy('date');
        $totalPoints = intval($records->sum('points'));
        $totalRecordCount = $records->count();
        $allRecords = $records->with('redaItem.RedaCategory')->get();
        $level = $this->calculateLevel($totalPoints, $totalRecordCount);
        // switch on level value
        $redaState = 'حيادي';
        if ($totalPoints >= 100) {
            $redaState = 'مرضي';
        } elseif ($totalPoints < 0) {
            $redaState = 'قليل رضا';
        }
        $categoryCounts = $allRecords->groupBy(fn ($record) => $record->redaItem->redaCategory->name)->map(fn ($items) => count($items));

        $categorySum = $allRecords->groupBy(fn ($record) => $record->redaItem->redaCategory->name)->map(function ($items) {
            $sum = 0;
            foreach ($items as $item) {
                $sum += $item['points'];
            }

            return $sum;
        });
        $negativeItems = $records->whereHas('redaItem', function ($query): void {
            $query->where('is_negative', true);
        })->count();

        $actualRecords = [];
        foreach ($rawActualRecords as $key => $value) {
            $recordsArray = collect($value);

            $tempRecord = [
                'date' => $key,
                'total_points' => intval($recordsArray->sum('points')),
                'total_record_count' => $recordsArray->count(),
                'reda_records' => $recordsArray,
            ];
            array_push($actualRecords, $tempRecord);
        }

        return [
            'total_points' => $totalPoints,
            'total_record_count' => $totalRecordCount,
            'negative_record_count' => $negativeItems,
            'positive_record_count' => $totalRecordCount - $negativeItems,
            'reda_records' => $actualRecords,
            'level' => $level,
            'reda_state' => $redaState,
            'category_counts' => $categoryCounts,
            'category_sum' => $categorySum,
        ];
    }

    public function onlineAvailabilitySlots()
    {
        return $this->hasMany(OnlineAvailabilitySlot::class);
    }

    public function promises()
    {
        return $this->hasMany(Promise::class);
    }

    /**
     * Get the student ranked immediately before this student in system-wide ranking
     * Returns array with student data and points difference
     */
    public function getPreviousSystemWideRankedStudent(): ?array
    {
        return $this->getNeighboringRankedStudent('system_wide_rank', 'previous');
    }

    /**
     * Get the student ranked immediately after this student in system-wide ranking
     * Returns array with student data and points difference
     */
    public function getNextSystemWideRankedStudent(): ?array
    {
        return $this->getNeighboringRankedStudent('system_wide_rank', 'next');
    }

    /**
     * Get the student ranked immediately before this student in group ranking
     * Returns array with student data and points difference
     */
    public function getPreviousGroupRankedStudent(): ?array
    {
        return $this->getNeighboringRankedStudent('group_rank', 'previous');
    }

    /**
     * Get the student ranked immediately after this student in group ranking
     * Returns array with student data and points difference
     */
    public function getNextGroupRankedStudent(): ?array
    {
        return $this->getNeighboringRankedStudent('group_rank', 'next');
    }

    protected function calculateLevel($score, $count)
    {
        // Define how much score and count contribute to the level.
        // For example, every 100 points of score might be worth 1 point,
        // and every 10 activities (count) might be worth 1 point.
        $scoreValue = $score / 100; // Adjust this value based on your scoring system.
        $countValue = $count / 10; // Adjust based on how much you value engagement vs. performance.

        // Combine the two values to get a total points.
        $totalPoints = $scoreValue + $countValue;

        // Convert total points into a level.
        // This example uses a simple linear scale where every 10 points increases the level by 1.
        // You might want to use a more complex scale or even a logarithmic scale if levels should be harder to achieve over time.
        $level = floor($totalPoints / 10);

        return $level;
    }

    /**
     * Get a neighboring ranked student
     *
     * @param  string  $rankType  'system_wide_rank' or 'group_rank'
     * @param  string  $direction  'previous' or 'next'
     * @return array|null Array with student data and points difference, or null
     */
    private function getNeighboringRankedStudent(string $rankType, string $direction): ?array
    {
        $rankValue = $this->$rankType;

        if ($rankValue === null) {
            return null;
        }

        // For group ranking, also check if group exists
        if ($rankType === 'group_rank' && $this->group === null) {
            return null;
        }

        // Determine if we should apply level-based filtering
        $applyLevelFiltering = $this->shouldApplyLevelFiltering($rankType);

        $query = Student::where('idle', false)
            ->select(['id', 'name', 'image', 'xp', 'system_wide_rank', 'group_rank', 'group']);

        // Add group filter for group ranking
        if ($rankType === 'group_rank') {
            $query->where('group', $this->group);
        }

        // Apply level-based filtering for system-wide rankings
        if ($applyLevelFiltering) {
            $studentGroup = $this->groupModel;
            $studentLevel = $studentGroup ? $studentGroup->level : null;

            if ($studentLevel !== null) {
                // Filter neighbors based on their group level
                // A student at level 1 can see neighbors from levels 1, 2, 3
                // A student at level 2 can see neighbors from levels 2, 3
                // A student at level 3 can only see neighbors from level 3
                $query->whereHas('groupModel', function ($groupQuery) use ($studentLevel) {
                    $groupQuery->where('level', '>=', $studentLevel);
                });
            }
        }

        // Apply rank filter and ordering based on direction
        if ($direction === 'previous') {
            // Previous = better rank (lower number, higher coins)
            $query->where($rankType, '<', $rankValue)
                ->orderBy($rankType, 'desc');
        } else {
            // Next = worse rank (higher number, lower coins)
            $query->where($rankType, '>', $rankValue)
                ->orderBy($rankType, 'asc');
        }

        $student = $query->first();

        if (! $student) {
            return null;
        }

        // Calculate points difference
        // Previous student has more xp, next student has fewer xp
        $pointsDifference = $direction === 'previous'
            ? $student->xp - $this->xp
            : $this->xp - $student->xp;

        return [
            'student' => $student,
            'points_difference' => $pointsDifference,
        ];
    }

    /**
     * Determine if level-based filtering should be applied for neighbor visibility
     *
     * Level-based filtering means a student can only see neighbors from their group level or below.
     * For example:
     * - Level 1 students can see neighbors from levels 1, 2, and 3
     * - Level 2 students can see neighbors from levels 2 and 3
     * - Level 3 students can only see neighbors from level 3
     *
     * This applies to ALL students regardless of permissions.
     *
     * @param  string  $rankType  'system_wide_rank' or 'group_rank'
     */
    private function shouldApplyLevelFiltering(string $rankType): bool
    {
        // Apply level-based filtering for system-wide rankings only
        // Group rankings don't need filtering since all students in a group have the same level
        if ($rankType === 'group_rank') {
            return false;
        }

        // Get the student's group level
        $studentGroup = $this->groupModel;

        if (! $studentGroup || ! isset($studentGroup->level)) {
            // If no group or level is set, don't apply filtering
            return false;
        }

        // Apply level-based filtering for system-wide rankings
        return true;
    }
}
