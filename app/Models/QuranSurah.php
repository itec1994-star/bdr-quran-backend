<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class QuranSurah extends Model
{
    use HasFactory;

    protected $guarded = [];

    public static function getSurahPages($name)
    {
        $cachedPages = Cache::get('quran_surahs:' . $name);
        if ($cachedPages) {
            return $cachedPages;
        } else {
            $pages = (float) DB::table('quran_surahs')->where('name', $name)->get()[0]->pages;
            Cache::set('quran_surahs:' . $name, $pages);

            return $pages;
        }
    }
}
