<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepeatRecord extends Model
{
    use HasFactory;

    protected $guarded = [];

    // TODO: Fix n+1 problem
    protected $appends = ['reciter_name'];

    public static function createFromRepeat($query, $options)
    {
        $repeatRecord = [
            'student_id' => $options['student_id'] ?? $query->student_id,
            'repeat_id' => $query->id,
            'name' => $query->name,
            'repeats' => $options['repeats'] ?? 0,
            'mark' => $options['mark'] ?? null,
            'notes' => $options['notes'] ?? null,
            'date' => $options['date'] ?? $query->last_repeat,
            'method' => $options['method'] ?? null,
            'total' => $options['total'] ?? $query->repeats,
            'reciter_id' => $options['reciter_id'] ?? null,
        ];
        if (isset($options['type'])) {
            $repeatRecord['type'] = $options['type'];
        }
        if (isset($options['status'])) {
            $repeatRecord['status'] = $options['status'];
        }

        return RepeatRecord::query()->create($repeatRecord);
    }

    public function pages()
    {
        return QuranSurah::getSurahPages($this->name);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function reciter()
    {
        return $this->belongsTo(Student::class, 'reciter_id');
    }

    public function repeat(): BelongsTo
    {
        return $this->belongsTo(Repeat::class);
    }

    protected function reciterName(): Attribute
    {
        return Attribute::make(get: fn () => $this->reciter()->get()->first()->name ?? null);
    }
}
