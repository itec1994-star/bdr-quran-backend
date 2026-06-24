<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TruthTicket extends Model
{
    use HasFactory;

    protected $guarded = [];

    public static function addFromProgram(TruthProgram $truthProgram)
    {
        $tickets = $truthProgram->truthTickets()->createMany([
            // tarteel
            [
                'student_id' => $truthProgram->student_id,
                'date' => $truthProgram->date,
                'category' => 'tarteel',
                'tickets' => $truthProgram->tarteel_pages * 15,
            ],
            // quranic prayer
            [
                'student_id' => $truthProgram->student_id,
                'date' => $truthProgram->date,
                'category' => 'quranic_prayer',
                'tickets' => $truthProgram->quranic_prayer_r_number * 5 + ($truthProgram->quranic_prayer_pages ?? 0) * 20,
            ],
            // online
            [
                'student_id' => $truthProgram->student_id,
                'date' => $truthProgram->date,
                'category' => 'online',
                'tickets' => $truthProgram->online_ini * 50,
            ],
            // situations
            [
                'student_id' => $truthProgram->student_id,
                'date' => $truthProgram->date,
                'category' => 'situation',
                'tickets' => $truthProgram->truthSituations->sum(fn ($item) => $item['is_positive'] || $item['is_corrected'] ? 35 : -20),
            ],
            // lost time
            [
                'student_id' => $truthProgram->student_id,
                'date' => $truthProgram->date,
                'category' => 'lost_time',
                'tickets' => min((2 - $truthProgram->truthLostTime->hours) * 75, 0),
            ],
            // program
            [
                'student_id' => $truthProgram->student_id,
                'date' => $truthProgram->date,
                'category' => 'program',
                'tickets' => $truthProgram->truthNormalProgram->mokoth * 200
                + $truthProgram->truthNormalProgram->bakarah * 200
                + $truthProgram->truthNormalProgram->anaam * 150
                + (($truthProgram->truthNormalProgram->sunan >= 14) ? 50 : ($truthProgram->truthNormalProgram->sunan >= 10 ? 30 : 0)),
            ],
        ]);

        return $tickets->sum('tickets');
    }
}
