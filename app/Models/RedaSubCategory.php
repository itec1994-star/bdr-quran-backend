<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedaSubCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'reda_category_id'];

    public function redaItems()
    {
        return $this->hasMany(RedaItem::class);
    }

    public function redaCategory()
    {
        return $this->belongsTo(RedaCategory::class);
    }
}
