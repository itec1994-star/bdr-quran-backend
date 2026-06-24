<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RamadanProgram extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $with = ['situations'];

    public function situations()
    {
        return $this->hasMany(RamadanSituations::class);
    }

    public function calculateColors()
    {
        $properties = RamadanStudentProperties::query()->firstWhere('student_id', $this->student_id);
        // suhbah (tilaweh_m page average is 2)
        $this->suhbah_hours = round((($this->tilaweh * $properties->tilaweh_avg) / 60 + ($this->tilaweh_m * 2) / 60 + $this->hifz) * 4) / 4;
        $this->suhbah_color = $this->suhbah_hours >= 2.0 ? 'green' : ($this->suhbah_hours >= 1.5 ? 'yellow' : 'red');
        // new
        $new_goal = $properties->new_pages_goal;
        $this->new_color = $this->new_pages >= $new_goal ? 'green' : ($this->new_pages >= ($new_goal / 2) ? 'yellow' : 'red');

        // tikrar
        $tikrar_goal = $properties->tikrar_pages_goal;
        $this->tikrar_color = $this->tikrar_pages >= $tikrar_goal ? 'green' : ($this->tikrar_pages >= ($tikrar_goal / 2) ? 'yellow' : 'red');

        // program
        $points = [
            'tahajud' => $this->tahajud * 14,
            'zikr_hours' => $this->zikr_hours * 14,
            'mkoth' => $this->mkoth * 14,
            'taraweh' => $this->taraweh * 0.55,
            'taraweh_full' => $this->taraweh_full ? $this->taraweh * 0.55 : 0,
            'tilaweh' => ($this->tilaweh / 20) * 4,
            'tilaweh_m' => ($this->tilaweh_m / 20) * 10,
            'hifz' => $this->hifz * 14,
            'e_siam' => $this->e_siam == 0 ? 5 : ($this->e_siam * -8),
            'faraed' => (5 - $this->faraed) * -5,
            'sunan' => $this->sunan * 0.5,
            'duha' => $this->duha ? 2 : 0,
            'awabeen' => $this->awabeen ? 1 : 0,
            'wetr' => $this->wetr ? 2 : 0,
            'tahlil' => str_contains((string) config('app.url'), 'gr')
                ? $this->tahlil * 0.004
                : min($this->tahlil * 0.004, 30),
            'faraed_on_time' => $this->faraed_on_time,
            'tikrar_on_faraed' => $this->tikrar_on_faraed,
            'zikr' => $this->zikr ? 5 : 0,
            'zikr_tahajud' => $this->zikr_tahajud ? 5 : 0,
            'fajr_on_mosque' => $this->fajr_on_mosque ? 5 : 0,
            'mokoth_duha' => $this->mokoth_duha ? 10 : 0,
            'suhur_on_time' => $this->suhur_on_time ? 3 : 0,
            'study' => $this->study !== null ? $this->study * 7 : 0,
        ];
        $this->mark = array_sum($points);
        $this->program_color = $this->mark >= 80.0 ? 'green' : ($this->mark >= 60.0 ? 'yellow' : 'red');
        // eSiam
        $this->e_siam_color = $this->e_siam == 0.0 ? 'green' : 'red';
        // bir
        $birSituations = $this->situations()->where('type', 'bir');
        $this->bir_points = 2 * $birSituations->sum('positive') - $birSituations->count();
        $this->bir_color = $this->bir_points >= 3 ? 'green' : ($this->bir_points >= 1 ? 'yellow' : 'red');
        // mujahada
        $mujahadaSituations = $this->situations()->where('type', 'mujahada');
        $this->mujahada_points = 2 * $mujahadaSituations->sum('positive') - $mujahadaSituations->count();
        $this->mujahada_color = $this->mujahada_points >= 3 ? 'green' : ($this->mujahada_points >= 1 ? 'yellow' : 'red');

        // save
        $this->save();
    }

    public function result()
    {
        return [
            'id' => $this->id,
            'date' => $this->date,
            'suhbah' => [
                'hours' => $this->suhbah_hours,
                'color' => $this->suhbah_color,
            ],
            'new' => [
                'pages' => $this->new_pages,
                'color' => $this->new_color,
            ],
            'tikrar' => [
                'pages' => $this->tikrar_pages,
                'color' => $this->tikrar_color,
            ],
            'program' => [
                'mark' => $this->mark,
                'color' => $this->program_color,
            ],
            'e_siam' => [
                'hours' => $this->e_siam,
                'color' => $this->e_siam_color,
            ],
            'bir' => [
                'points' => $this->bir_points,
                'color' => $this->bir_color,
            ],
            'mujahada' => [
                'points' => $this->mujahada_points,
                'color' => $this->mujahada_color,
            ],
        ];
    }
}
