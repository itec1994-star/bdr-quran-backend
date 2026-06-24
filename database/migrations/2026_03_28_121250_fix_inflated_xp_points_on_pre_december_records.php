<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fix xp_points on old unlinked quran records.
 *
 * Root causes addressed:
 *
 * 1. The 2025-12-07 migration set xp_points = points (coins) for all records.
 *    Before ~Nov 30, coins were at 2/page for repeats (config('reward.repeat')
 *    was 2). XP should be 1/page, so those records have 2× the correct XP.
 *    Fix: points / 2.0 (no rounding — column is now DECIMAL).
 *
 * 2. Nov 30 transition day: mixed rates. Match to repeat_records for correct
 *    value; halve any unmatched.
 *
 * 3. Quran hifz records (old/new pages) got xp_points = coins, but
 *    xp.old = 0 and xp.new = 0, so their XP should be 0.
 *
 * 4. Manual coin operations (category='quran', details IS NULL, very large
 *    round amounts) got xp_points = points via creating event fallback.
 *    These are coin-only and should have xp_points = 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Pre-Nov-30 repeat records: halve using points / 2.0 (2× → 1×)
        DB::update("
            UPDATE records r
            LEFT JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = r.points / 2.0
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.xp_points = r.points
              AND r.details IS NULL
              AND r.created_at < '2025-11-30'
              AND qr.id IS NULL
        ");

        // 2. Nov 30 transition: match to repeat_records for correct XP
        DB::update("
            UPDATE records r
            INNER JOIN repeat_records rr ON rr.student_id = r.student_id
              AND rr.status = 'accepted'
              AND ABS(TIMESTAMPDIFF(SECOND, r.created_at, rr.created_at)) <= 5
            INNER JOIN quran_surahs qs ON qs.name = rr.name
            LEFT JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = rr.repeats * qs.pages
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.xp_points = r.points
              AND r.details IS NULL
              AND r.created_at >= '2025-11-30'
              AND r.created_at < '2025-12-01'
              AND qr.id IS NULL
        ");

        // Unmatched Nov 30: halve (majority were still 2×)
        DB::update("
            UPDATE records r
            LEFT JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = r.points / 2.0
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.xp_points = r.points
              AND r.details IS NULL
              AND r.created_at >= '2025-11-30'
              AND r.created_at < '2025-12-01'
              AND qr.id IS NULL
        ");

        // 3. Zero out quran hifz records (old/new pages earn 0 XP)
        DB::update("
            UPDATE records r
            INNER JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = 0
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.xp_points = r.points
              AND r.details IS NULL
              AND r.xp_points != 0
        ");

        // 4. Zero out post-Nov-30 manual coin operations (large amounts, no repeat_record match).
        //    Pre-Nov-30 manual entries are halved (step 1) — most come in +/- pairs that cancel.
        DB::update("
            UPDATE records r
            LEFT JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = 0
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.xp_points = r.points
              AND r.details IS NULL
              AND qr.id IS NULL
              AND ABS(r.points) >= 500
              AND NOT EXISTS (
                  SELECT 1 FROM repeat_records rr
                  WHERE rr.student_id = r.student_id
                    AND rr.status = 'accepted'
                    AND ABS(TIMESTAMPDIFF(SECOND, r.created_at, rr.created_at)) <= 60
              )
        ");

        // 5. Create XP adjustment records for students whose records sum
        //    doesn't match their active repeated pages.
        //    Root cause: when old repeats were frozen, autoFreezeIfEligible()
        //    couldn't find unlinked records (details IS NULL), so no deduction
        //    was created. Fix: compute the exact diff and insert one adjustment.
        $students = DB::select("
            SELECT s.id,
              COALESCE((
                SELECT ROUND(SUM(r.xp_points), 2)
                FROM records r
                WHERE r.student_id = s.id AND r.deleted_at IS NULL
                  AND r.category NOT IN ('bonus', 'redemption', 'rank_improvement', 'rank_penalty')
              ), 0) as records_xp,
              COALESCE((
                SELECT ROUND(SUM(
                  CASE WHEN rep.status = 'ACTIVE' THEN rep.repeats ELSE 0 END * qs.pages
                ), 2)
                FROM repeats rep
                JOIN quran_surahs qs ON qs.name = rep.name
                WHERE rep.student_id = s.id
              ), 0) as expected_xp
            FROM students s
            HAVING records_xp > expected_xp AND expected_xp >= 0
        ");

        foreach ($students as $student) {
            $excess = round($student->records_xp - $student->expected_xp, 2);
            if ($excess > 0) {
                DB::table('records')->insert([
                    'student_id' => $student->id,
                    'points' => 0,
                    'xp_points' => -$excess,
                    'category' => 'quran',
                    'date' => now(),
                    'details' => 'xp_adjustment:frozen_repeat_deduction_fix',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 6. Recalculate students.xp using raw SQL
        DB::statement("
            UPDATE students s
            SET s.xp = GREATEST(0, COALESCE((
                SELECT ROUND(SUM(r.xp_points), 2)
                FROM records r
                WHERE r.student_id = s.id
                  AND r.deleted_at IS NULL
                  AND r.category NOT IN ('bonus', 'redemption', 'rank_improvement', 'rank_penalty')
            ), 0))
        ");
    }

    public function down(): void
    {
        // Reverse: restore xp_points = points for all affected records
        DB::update("
            UPDATE records r
            LEFT JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = r.points
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.details IS NULL
              AND qr.id IS NULL
        ");

        DB::update("
            UPDATE records r
            INNER JOIN quran_records qr ON qr.record_id = r.id
            SET r.xp_points = r.points
            WHERE r.deleted_at IS NULL
              AND r.category = 'quran'
              AND r.details IS NULL
        ");

        // Recalculate all students using raw SQL
        DB::statement("
            UPDATE students s
            SET s.xp = GREATEST(0, COALESCE((
                SELECT ROUND(SUM(r.xp_points), 2)
                FROM records r
                WHERE r.student_id = s.id
                  AND r.deleted_at IS NULL
                  AND r.category NOT IN ('bonus', 'redemption', 'rank_improvement', 'rank_penalty')
            ), 0))
        ");
    }
};
