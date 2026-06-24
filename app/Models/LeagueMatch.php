<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeagueMatch extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function leagueRound()
    {
        return $this->belongsTo(LeagueRound::class);
    }
}
