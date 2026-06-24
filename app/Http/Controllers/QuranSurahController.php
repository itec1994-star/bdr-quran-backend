<?php

namespace App\Http\Controllers;

use App\Models\QuranSurah;

class QuranSurahController extends Controller
{
    public function index()
    {
        $surahs = QuranSurah::all();

        return response($surahs, 200);
    }
}
