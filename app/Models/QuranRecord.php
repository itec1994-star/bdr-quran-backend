<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuranRecord extends Model
{
    use HasFactory;

    protected $guarded = [];

    // TODO: Fix n+1 problem
    protected $appends = ['reciter_name'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function reciter()
    {
        return $this->belongsTo(Student::class, 'reciter_id');
    }

    protected function reciterName(): Attribute
    {
        return Attribute::make(get: fn () => $this->reciter()->get()->first()->name ?? null);
    }
}
