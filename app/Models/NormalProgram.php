<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NormalProgram extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function calculatePoints()
    {
        $arr = [
            'faraed' => (5 - $this->faraed) * -2,
            'sunan' => $this->sunan > 12 ? 2 : ($this->sunan > 6 ? 1 : 0),
            'tahajud' => $this->tahajud * 4,
            'duha' => $this->duha ? 1 : 0,
            'awabeen' => $this->awabeen ? 1 : 0,
            'witr' => $this->witr ? 1 : 0,
            'qiam' => $this->qiam * 4,
            'mokoth' => $this->mokoth * 2,
            'bakarah' => $this->bakarah ? 1 : 0,
            'anaam' => $this->anaam ? 1 : 0,
            'siam' => $this->siam ? 2 : 0,
            'awrad' => $this->awrad * 2,
            'hifz' => $this->hifz * 2,
            'zikr' => $this->zikr ? 1 : 0,
            'mokoth_duha' => $this->mokoth_duha ? 1 : 0,
        ];

        $points = 0;
        foreach ($arr as $value) {
            $points += $value;
        }
        $this->points = (int) round($points / 14.28 * 100);
        $this->save();
    }
}
