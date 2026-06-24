<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedaRecord extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'reda_item_id', 'points', 'count', 'date'];

    public function redaItem()
    {
        return $this->belongsTo(RedaItem::class);
    }

    // relation with student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
