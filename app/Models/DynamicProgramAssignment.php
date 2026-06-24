<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DynamicProgramAssignment extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function program()
    {
        return $this->belongsTo(DynamicProgram::class, 'dynamic_program_id');
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
}
