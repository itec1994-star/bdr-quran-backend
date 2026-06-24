<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SilaProgram extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function calculatePoints()
    {
        $arr = [
            'tawasul_parents' => $this->tawasul_parents ? 1 : 0,
            'siwak' => $this->siwak ? 1 : 0,
            'iqam_salah' => $this->iqam_salah / 5,
            'doaa_abi_dardaa' => $this->doaa_abi_dardaa ? 1 : 0,
            'athkar_salah' => $this->athkar_salah / 5,
            'aafat_lisan' => $this->aafat_lisan ? 1 : 0,
            'salah_in_mubah' => $this->salah_in_mubah / 5,
            'salah_in_time' => $this->salah_in_time / 5,
            'qadaa_hajat_alakh' => $this->qadaa_hajat_alakh ? 1 : 0,
            'ibtisama' => $this->ibtisama ? 1 : 0,
            'drink_sitting' => $this->drink_sitting ? 1 : 0,
            'mukuth' => $this->mukuth ? 1 : 0,
            'ayat_kursi' => $this->ayat_kursi / 5,
            'thanks' => $this->thanks ? 1 : 0,
            'doaa_tawajoh' => $this->doaa_tawajoh / 5,
            'salam' => $this->salam ? 1 : 0,
            'istishfaa' => $this->istishfaa ? 1 : 0,
            'aadab_tarik' => $this->aadab_tarik ? 1 : 0,
            'isbagh_wodoo' => $this->isbagh_wodoo ? 1 : 0,
            'basmalah' => $this->basmalah ? 1 : 0,
            'keep_in_wodoo' => $this->keep_in_wodoo ? 1 : 0,
            'bir_parents' => $this->bir_parents ? 1 : 0,
            'tahleel' => $this->tahleel ? 1 : 0,
            'sleep_sunan' => $this->sleep_sunan ? 1 : 0,
            'taridat' => $this->taridat ? 1 : 0,
            'jumaa_tabkeer' => $this->jumaa_tabkeer ? 0.25 : 0,
            'jumaa_kahef' => $this->jumaa_kahef ? 0.25 : 0,
            'jumaa_ightisal' => $this->jumaa_ightisal ? 0.25 : 0,
            'jumaa_salah_nabi' => $this->jumaa_salah_nabi ? 0.25 : 0,
        ];

        $points = 0;
        foreach ($arr as $value) {
            $points += $value;
        }
        $this->points = $points * 4;
        $this->save();
    }
}
