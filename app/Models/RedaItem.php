<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedaItem extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'icon', 'points', 'reda_category_id', 'reda_sub_category_id', 'is_ngeative', 'is_countable'];

    public function redaCategory()
    {
        return $this->belongsTo(RedaCategory::class);
    }

    public function redaRecords()
    {
        return $this->hasMany(RedaRecord::class);
    }
}
