<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DynamicProgramSubmission extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'selections' => 'array',
        'date' => 'date:Y-m-d',
    ];

    public function program()
    {
        return $this->belongsTo(DynamicProgram::class, 'dynamic_program_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
