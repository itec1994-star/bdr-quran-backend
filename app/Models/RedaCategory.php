<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RedaCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function redaItems()
    {
        return $this->hasMany(RedaItem::class);
    }

    public function redaSubCategory()
    {
        return $this->hasMany(RedaSubCategory::class);
    }
}
