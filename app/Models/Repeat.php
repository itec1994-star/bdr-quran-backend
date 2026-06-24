<?php

namespace App\Models;

use App\Services\ColorCalc;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Override;
use Throwable;

class Repeat extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $appends = ['surah_index', 'last_mark', 'last_status', 'active_repeats', 'active_points'];

    protected $attributes = [
        'status' => 'ACTIVE',
    ];

    public static function surahsPages($surahsNames)
    {
        $pages = 0;

        // ! improve this logic
        foreach ($surahsNames as $name) {
            $pages += QuranSurah::getSurahPages($name);
        }

        return $pages;
    }

    public function getSurahIndexAttribute()
    {
        return $this->surahIndex();
    }

    public function repeatRecords()
    {
        return $this->hasMany(RepeatRecord::class);
    }

    public function pages()
    {
        return QuranSurah::getSurahPages($this->name);
    }

    public function surahIndex()
    {
        $surah = DB::table('quran_surahs')->where('name', $this->name)->first();

        return $surah ? (int) $surah->id : 0;
    }

    public function quranSurah(): BelongsTo
    {
        return $this->belongsTo(QuranSurah::class, 'name', 'name');
    }

    #[Override]
    public function save(array $options = [])
    {
        $this->mergeAttributesFromClassCasts();

        $query = $this->newModelQuery();

        // If the "saving" event returns false we'll bail out of the save and return
        // false, indicating that the save failed. This provides a chance for any
        // listeners to cancel save operations if validations fail or whatever.
        if ($this->fireModelEvent('saving') === false) {
            return false;
        }

        // If the model already exists in the database we can just update our record
        // that is already in this database using the current IDs in this "where"
        // clause to only update this model. Otherwise, we'll just insert them.
        if ($this->exists) {
            $saved = $this->isDirty() ?
                $this->performUpdate($query) : true;
            if (! isset($options['edit'])) {
                // ######## save new repeat record ########
                $RepeatRecord = RepeatRecord::createFromRepeat($this, $options);
            }
        }

        // If the model is brand new, we'll insert it into our database and set the
        // ID attribute on the model to the value of the newly inserted row's ID
        // which is typically an auto-increment value managed by the database.
        else {
            $saved = $this->performInsert($query);

            if (! $this->getConnectionName() &&
                $connection = $query->getConnection()) {
                $this->setConnection($connection->getName());
            }
            // ######## save new repeat record ########
            $RepeatRecord = RepeatRecord::createFromRepeat($this, $options);
        }

        // If the model is successfully saved, we need to do a few more things once
        // that is done. We will call the "saved" method here to run any actions
        // we need to happen after a model gets successfully saved right here.
        if ($saved) {
            $this->finishSave($options);
        }

        return $RepeatRecord ?? null;
    }

    public function currentColor($largeRepeatFactor = 1)
    {
        return ColorCalc::create()->currentColor($this, $largeRepeatFactor);
    }

    public function remainingDaysBeforeColorChange($largeRepeatFactor = 1)
    {
        return ColorCalc::create()->remainingDaysBeforeColorChange($this, $largeRepeatFactor);
    }

    public function autoFreezeIfEligible(bool $bulkMode = false): bool
    {
        static $freezeColumnsReady = null;

        if ($freezeColumnsReady === null) {
            $freezeColumnsReady = Schema::hasColumns($this->getTable(), [
                'status',
                'frozen_at',
                'saved_reps',
                'revival_progress',
            ]);
        }

        if (! $freezeColumnsReady) {
            return false;
        }

        if (($this->status ?? 'ACTIVE') !== 'ACTIVE') {
            return false;
        }

        $lastRepeatValue = $this->last_repeat;
        if (empty($lastRepeatValue)) {
            return false;
        }

        try {
            $lastRepeat = Carbon::parse($lastRepeatValue);
        } catch (Throwable $error) {
            return false;
        }

        $daysSinceLastRecited = Carbon::now()->diffInDays($lastRepeat, true);
        $threshold = $this->greyThresholdDays();

        if ($daysSinceLastRecited < $threshold) {
            return false;
        }

        $savedReps = (int) ($this->repeats ?? 0);
        $this->status = 'FROZEN';
        $this->frozen_at = Carbon::now();
        $this->saved_reps = $savedReps;
        $this->repeats = 0;
        $this->points = 0;
        $this->revival_progress = null;
        $this->save(['edit' => true]);

        // Deduct XP contributed by this repeat.
        // Compare what records say vs what active repeats expect — the diff
        // is the excess that needs deducting. This works regardless of whether
        // records are linked (new) or unlinked (old), and respects capping.
        $student = Student::find($this->student_id);
        if ($student) {
            $recordsXp = (float) $student->records()
                ->whereNotIn('category', ['bonus', 'redemption', 'rank_improvement', 'rank_penalty'])
                ->sum('xp_points');

            $expectedXp = (float) DB::table('repeats')
                ->join('quran_surahs', 'quran_surahs.name', '=', 'repeats.name')
                ->where('repeats.student_id', $this->student_id)
                ->where('repeats.status', 'ACTIVE')
                ->sum(DB::raw('repeats.repeats * quran_surahs.pages'));

            $excess = round($recordsXp - $expectedXp, 2);
            if ($excess > 0) {
                if ($bulkMode) {
                    // Bypass Record model events to skip per-freeze ranking recalculation.
                    // The caller is responsible for recalculating rankings in bulk afterward.
                    DB::table('records')->insert([
                        'student_id' => $this->student_id,
                        'points' => 0,
                        'xp_points' => -$excess,
                        'category' => 'quran',
                        'date' => Carbon::now(),
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                    $student->recalculateXp();
                    $student->save();
                } else {
                    Record::create([
                        'student_id' => $this->student_id,
                        'points' => 0,
                        'xp_points' => -$excess,
                        'category' => 'quran',
                        'date' => Carbon::now(),
                    ]);
                }
            }
        }

        return true;
    }

    public function greyThresholdDays(): int
    {
        $reps = (int) ($this->repeats ?? 0);

        if ($reps <= 10) {
            return 21;
        }

        if ($reps <= 25) {
            return 60;
        }

        return 90;
    }

    protected function lastMark(): Attribute
    {
        return Attribute::make(get: function () {
            $repeatsRecords = $this->repeatRecords()->get();
            if (count($repeatsRecords)) {
                return $this->repeatRecords()->get()->sortByDesc('date')->first()->mark;
            }

            return null;
        });
    }

    protected function lastStatus(): Attribute
    {
        return Attribute::make(get: function () {
            $repeatsRecords = $this->repeatRecords()->get();
            if (count($repeatsRecords)) {
                return $this->repeatRecords()->get()->sortByDesc('date')->first()->status;
            }

            return null;
        });
    }

    /**
     * Get the active repeats count (0 if frozen, otherwise the actual repeats value)
     */
    protected function activeRepeats(): Attribute
    {
        return Attribute::make(get: fn () => ($this->status ?? 'ACTIVE') === 'FROZEN' ? 0 : $this->repeats);
    }

    /**
     * Get the active points (0 if frozen, otherwise the actual points value)
     */
    protected function activePoints(): Attribute
    {
        return Attribute::make(get: fn () => ($this->status ?? 'ACTIVE') === 'FROZEN' ? 0 : $this->points);
    }
}
