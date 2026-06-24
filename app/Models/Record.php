<?php

namespace App\Models;

use App\Services\StudentRankingService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Override;

class Record extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Flag to prevent double-processing when creating records via Record::create()
     */
    private static $skipCreatedEvent = false;

    protected $guarded = [];

    protected $casts = [
        'xp_points' => 'float',
    ];

    public static function categories(): array
    {
        return ['quran', 'reading', 'skills', 'program', 'bonus', 'redemption', 'rank_improvement', 'rank_penalty'];
    }

    public static function create(array $attributes = [])
    {
        return DB::transaction(function () use ($attributes) {
            // Set flag to prevent the created event from double-processing
            static::$skipCreatedEvent = true;

            // Create the record
            $model = static::query()->create($attributes);

            // Reset the flag immediately after creation
            static::$skipCreatedEvent = false;

            // Fetch student
            $student = Student::find($attributes['student_id']);

            // Calculate total coins using SQL sum
            $startDate = config('student.coins_recalculation_start_date');
            $totalCoinsQuery = $student->records();
            if ($startDate) {
                $totalCoinsQuery->where('date', '>=', $startDate);
            }
            $student->coins = $totalCoinsQuery->sum('points');

            // Recalculate XP from records (SUM-based, floored at 0)
            $student->recalculateXp();

            $student->save();

            // Recalculate rankings for this student
            $category = $attributes['category'] ?? null;
            $xpPoints = $attributes['xp_points'] ?? $attributes['points'] ?? 0;
            $withRewards = $xpPoints >= 0;
            self::triggerRankRecalculation($attributes['student_id'], $category, $withRewards);

            return $model;
        });
    }

    public static function addByRepeat(Repeat $repeat, $repeats, ?int $repeatRecordId = null)
    {
        $repeatDate = new Carbon($repeat->last_repeat);
        $startDate = new Carbon('2021-06-02');

        if ($startDate->gt($repeatDate) || $repeats == 0) {
            return;
        }

        $coinsFactor = config('reward.coins.repeat');
        $xpFactor = config('reward.xp.repeat');

        $surahPages = QuranSurah::getSurahPages($repeat->name);

        $attributes = [
            'student_id' => $repeat->student_id,
            'category' => 'quran',
            'date' => $repeat->last_repeat,
        ];

        if ($repeatRecordId) {
            $attributes['details'] = "repeat_record:{$repeatRecordId}";
        }

        if ($repeats < 0) {
            $attributes['points'] = $coinsFactor * $repeats * $surahPages;
            $attributes['xp_points'] = $xpFactor * $repeats * $surahPages;
            self::create($attributes);

            return;
        }

        $settings = RepeatRewardSetting::current();

        $threshold = (int) ($settings->threshold_repeats ?? 0);
        $periodDays = (int) ($settings->period_days ?? 0);
        $restrictedCoinsPerRepeat = (int) ($settings->restricted_coins_per_repeat ?? 0);
        $restrictedXpPerRepeat = (int) ($settings->restricted_xp_per_repeat ?? 0);

        $totalBefore = max(0, (int) $repeat->repeats - (int) $repeats);
        $totalAfter = (int) $repeat->repeats;

        $limitBaseCount = (int) ($repeat->limit_base_count ?? 0);

        $hasReachedThresholdBefore = $totalBefore >= $threshold || $limitBaseCount >= $threshold;

        $limitStartedAt = $repeat->limit_started_at ? new Carbon($repeat->limit_started_at) : null;

        $fullRepeats = 0;
        $restrictedRepeats = 0;

        if (! $hasReachedThresholdBefore && $threshold > 0) {
            if ($totalAfter <= $threshold) {
                $fullRepeats = $repeats;
            } else {
                $fullRepeats = $threshold - $totalBefore;
                $restrictedRepeats = $repeats - $fullRepeats;
                $repeat->limit_started_at = $repeatDate;
                $repeat->limit_base_count = $threshold;
            }
        } else {
            if ($periodDays > 0 && $limitStartedAt) {
                $periodEndsAt = $limitStartedAt->copy()->addDays($periodDays);

                if ($repeatDate->lt($periodEndsAt)) {
                    $restrictedRepeats = $repeats;
                } else {
                    $fullRepeats = $repeats;
                    $restrictedRepeats = 0;
                    $repeat->limit_started_at = $repeatDate;
                    if (! $repeat->limit_base_count) {
                        $repeat->limit_base_count = max($threshold, $totalAfter);
                    }
                }
            } else {
                $fullRepeats = $repeats;
                if ($periodDays > 0) {
                    $repeat->limit_started_at = $repeatDate;
                }
                if (! $repeat->limit_base_count) {
                    $repeat->limit_base_count = max($threshold, $totalAfter);
                }
            }
        }

        if ($repeat->isDirty(['limit_started_at', 'limit_base_count'])) {
            $repeat->save(['edit' => true]);
        }

        $fullCoins = $coinsFactor * $fullRepeats * $surahPages;
        $fullXp = $xpFactor * $fullRepeats * $surahPages;

        $restrictedCoins = $restrictedCoinsPerRepeat * $restrictedRepeats;
        $restrictedXp = $restrictedXpPerRepeat * $restrictedRepeats;

        $attributes['points'] = $fullCoins + $restrictedCoins;
        $attributes['xp_points'] = $fullXp + $restrictedXp;

        self::create($attributes);
    }

    /**
     * Boot the model and register event listeners
     */
    protected static function booted()
    {
        // Ensure xp_points is always set before insert.
        // Defaults to 0 (not points) — coins and XP are independent.
        static::creating(function ($record) {
            if ($record->xp_points === null) {
                $record->xp_points = 0;
            }
        });

        // Handle record creation (when using save() instead of create())
        // This event listener handles records created via $record->save() (e.g., from Record::addByRepeat)
        // Records created via Record::create() are handled by that method directly to maintain backward compatibility
        static::created(function ($record) {
            // Skip if this was called from Record::create() to prevent double-processing
            if (static::$skipCreatedEvent) {
                return;
            }

            DB::transaction(function () use ($record) {
                // Find the student
                $student = Student::find($record->student_id);
                if (! $student) {
                    return;
                }

                // Calculate total coins using SQL sum
                $startDate = config('student.coins_recalculation_start_date');
                $totalCoinsQuery = $student->records();
                if ($startDate) {
                    $totalCoinsQuery->where('date', '>=', $startDate);
                }
                $student->coins = $totalCoinsQuery->sum('points');

                // Recalculate XP from records (SUM-based, floored at 0)
                $student->recalculateXp();

                $student->save();

                // Recalculate rankings for this student
                $withRewards = ($record->xp_points ?? $record->points ?? 0) >= 0;
                self::triggerRankRecalculation($record->student_id, $record->category, $withRewards);
            });
        });

        // Handle record deletion (soft delete)
        static::deleted(function ($record) {
            DB::transaction(function () use ($record) {
                // Find the student
                $student = Student::find($record->student_id);
                if (! $student) {
                    return;
                }

                // Calculate total coins using SQL sum
                $startDate = config('student.coins_recalculation_start_date');
                $totalCoinsQuery = $student->records();
                if ($startDate) {
                    $totalCoinsQuery->where('date', '>=', $startDate);
                }
                $student->coins = $totalCoinsQuery->sum('points');

                // Recalculate XP from records (SUM-based, floored at 0)
                $student->recalculateXp();

                $student->save();

                // Recalculate rankings WITHOUT rewards (deletion is not an achievement)
                self::triggerRankRecalculation($record->student_id, $record->category, false);

                // If the deleted record affected XP, recalculate all rankings to ensure
                // other students' ranks are updated correctly
                if ($record->category !== 'bonus' && $record->category !== 'redemption' &&
                    ! in_array($record->category, ['rank_improvement', 'rank_penalty'])) {
                    $rankingService = app(StudentRankingService::class);
                    $rankingService->recalculateAllSystemWideRankings(false);
                    $rankingService->recalculateAllGroupRankings();
                }
            });
        });
    }

    /**
     * Trigger rank recalculation for a student if the category allows it
     *
     * @param  bool  $withRewards  Whether to apply rank improvement rewards
     */
    private static function triggerRankRecalculation(int $studentId, ?string $category, bool $withRewards = true): void
    {
        // Skip rank recalculation for rank-related records to avoid infinite loops
        if (in_array($category, ['rank_improvement', 'rank_penalty'])) {
            return;
        }

        $rankingService = app(StudentRankingService::class);
        $rankingService->recalculateForStudent($studentId, $withRewards);
    }

    #[Override]
    public function update(array $attributes = [], array $options = [])
    {
        if (! $this->exists) {
            return false;
        }

        return DB::transaction(function () use ($attributes, $options) {
            $oldCategory = $this->category;

            // First update the record
            $result = $this->fill($attributes)->save($options);

            // Then update student coins and xp
            $studentId = $attributes['student_id'] ?? $this->student_id;
            $student = Student::find($studentId);

            // Calculate total coins using SQL sum
            $startDate = config('student.coins_recalculation_start_date');
            $totalCoinsQuery = $student->records();
            if ($startDate) {
                $totalCoinsQuery->where('date', '>=', $startDate);
            }
            $student->coins = $totalCoinsQuery->sum('points');

            // Recalculate XP from records (SUM-based, floored at 0)
            $oldXp = $student->xp;
            $student->recalculateXp();

            $student->save();

            // Recalculate rankings for this student
            // If XP decreased, don't award rewards
            $xpDifference = $student->xp - $oldXp;
            $withRewards = $xpDifference >= 0;
            $category = $attributes['category'] ?? $oldCategory;
            self::triggerRankRecalculation($studentId, $category, $withRewards);

            return $result;
        });
    }
}
