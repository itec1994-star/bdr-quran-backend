<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promise extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function promiseDones()
    {
        return $this->hasMany(PromiseDone::class);
    }
}
