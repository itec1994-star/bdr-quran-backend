<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public static function create($validated)
    {
        // For program records, coins and XP are the same (no separate multipliers)
        $record = Record::create([
            'student_id' => $validated['student_id'],
            'points' => $validated['mark'],
            'xp_points' => $validated['mark'],
            'category' => 'program',
            'date' => $validated['date'],
        ]);
        $validated['record_id'] = $record->id;

        return static::query()->create($validated);
    }

    public function record()
    {
        return Record::where('id', $this->record_id)->get()[0];
    }

    public function updateProgram($validated)
    {
        // For program records, coins and XP are the same (no separate multipliers)
        $this->record()->update([
            'student_id' => $validated['student_id'],
            'points' => $validated['mark'],
            'xp_points' => $validated['mark'],
            'category' => 'program',
            'date' => $validated['date'],
        ]);
        self::update($validated);
    }
}
