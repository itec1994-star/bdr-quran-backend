<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TruthProgram extends Model
{
    use HasFactory;

    // Primary Key
    public $primaryKey = 'id';
    // Timestamps
    public $timestamps = true;

    // Table Name
    protected $table = 'truth_programs';

    // fillable
    protected $fillable = [
        'date',
        'tarteel_pages',
        'online_ini',
        'prep_repeat_records_ids',
        'prep_hifz_records_ids',
        'quranic_prayer_repeat_records_ids',
        'prep_time',
        'quranic_prayer_r_number',
    ];

    protected $appends = ['tickets'];

    public function calculatedTickets()
    {
        // repeat tickets are just: accepted preps AND online
        // for quranic prayer repeats, they are already calculated with quranic_prayer_pages
        $repeatRecords = RepeatRecord::query()
            ->where('status', 'accepted')
            ->whereIn('id', $this->prep_repeat_records_ids ?? [])
            ->orWhere('method', 'o')
            ->where('date', $this->date)
            ->whereIn('repeat_id', $this->student()->first()->repeats()->pluck('id')->toArray())
            ->get();

        // get repeat tickets
        $repeatTickets = $repeatRecords->map(function ($record) {
            $pages = QuranSurah::getSurahPages($record->name);

            return $record->repeats * $pages * 10;
        })->flatten();

        // get online quranRecords by date, the date is the date of the program
        $quranRecords = QuranRecord::query()
            ->where('status', 'accepted')
            ->whereIn('id', $this->prep_hifz_records_ids ?? [])
            ->get();

        // get hifz tickets
        $hifzTickets = $quranRecords->map(fn ($record) => $record->new_pages * 125 + $record->old_pages * 35)->flatten();

        return $repeatTickets->sum() + $hifzTickets->sum();
    }

    // relations

    /**
     * Get the truth program's student.
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function truthSituations()
    {
        return $this->hasMany(TruthSituation::class);
    }

    public function truthLostTime()
    {
        return $this->hasOne(TruthLostTime::class);
    }

    public function truthNormalProgram()
    {
        return $this->hasOne(TruthNormalProgram::class);
    }

    public function truthTickets()
    {
        return $this->hasMany(TruthTicket::class);
    }

    protected function prepRepeatRecordsIds(): Attribute
    {
        return Attribute::make(get: fn ($value) => json_decode((string) $value), set: fn ($value) => ['prep_repeat_records_ids' => json_encode($value)]);
    }

    protected function prepHifzRecordsIds(): Attribute
    {
        return Attribute::make(get: fn ($value) => json_decode((string) $value), set: fn ($value) => ['prep_hifz_records_ids' => json_encode($value)]);
    }

    protected function quranicPrayerRepeatRecordsIds(): Attribute
    {
        return Attribute::make(get: fn ($value) => json_decode((string) $value), set: fn ($value) => ['quranic_prayer_repeat_records_ids' => json_encode($value)]);
    }

    protected function tickets(): Attribute
    {
        return Attribute::make(get: function ($value) {
            $calculatedTickets = $this->calculatedTickets();

            return $calculatedTickets + $this->truthTickets()->sum('tickets');
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'tarteel_pages' => 'integer',
            'online_ini' => 'boolean',
            'prep_repeat_records_ids' => 'json',
            'prep_hifz_records_ids' => 'json',
            'quranic_prayer_repeat_records_ids' => 'json',
            'prep_time' => 'float',
            'quranic_prayer_r_number' => 'integer',
        ];
    }
}
