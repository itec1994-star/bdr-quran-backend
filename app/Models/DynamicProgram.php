<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DynamicProgram extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'fields' => 'array',
    ];

    public function assignments()
    {
        return $this->hasMany(DynamicProgramAssignment::class);
    }

    public function submissions()
    {
        return $this->hasMany(DynamicProgramSubmission::class);
    }
}
