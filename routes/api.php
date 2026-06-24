<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BotController;
use App\Http\Controllers\DynamicProgramController;
use App\Http\Controllers\GetStudentProfile;
use App\Http\Controllers\GrantBonusCoins;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\GroupTeacherRoleController;
use App\Http\Controllers\LeagueMatchController;
use App\Http\Controllers\LeagueRoundController;
use App\Http\Controllers\NormalProgramController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\PromiseController;
use App\Http\Controllers\QuranRecordController;
use App\Http\Controllers\QuranSurahController;
use App\Http\Controllers\RamadanProgramController;
use App\Http\Controllers\RedaCategoryController;
use App\Http\Controllers\RedaItemController;
use App\Http\Controllers\RedaRecordController;
use App\Http\Controllers\RedaSubCategoryController;
use App\Http\Controllers\RedeemCoins;
use App\Http\Controllers\RepeatController;
use App\Http\Controllers\RepeatRecordController;
use App\Http\Controllers\RepeatSettingsController;
use App\Http\Controllers\SalahNabiController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SilaProgramController;
use App\Http\Controllers\StudentAchievementController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDynamicProgramController;
use App\Http\Controllers\StudentPermissionController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TruthProgramController;
use App\Http\Controllers\TruthTicketController;
use Illuminate\Support\Facades\Route;

// ######## API Routes #########

Route::post('login', [AuthController::class, 'loginStudent']);
Route::post('admin/login', [AuthController::class, 'loginAdmin']);
Route::get('groups', [GroupController::class, 'index']);
Route::get('students/lookup', [StudentController::class, 'lookup']);

Route::middleware('auth:student')->group(function (): void {
    Route::get('student/{student}/profile', GetStudentProfile::class)->name('student.profile');

    // Programs
    Route::apiResource('programs', ProgramController::class);
    // Ramadan programs
    Route::get('ramadan-programs/by-student/{id}', [RamadanProgramController::class, 'studentPrograms']);
    Route::get('ramadan-programs/students-properties', [RamadanProgramController::class, 'studentsProperties']);
    Route::put('ramadan-programs/students-properties/{student}', [RamadanProgramController::class, 'editStudentProperties']);
    Route::apiResource('ramadan-programs', RamadanProgramController::class);

    // Groups
    Route::apiResource('groups', GroupController::class)->except(['index']);
    Route::get('groups/{group}/permissions', [GroupController::class, 'permissions']);
    Route::post('groups/{group}/permissions', [GroupController::class, 'syncPermissions']);
    Route::get('groups/{group}/teacher-candidates', [GroupController::class, 'teacherCandidates']);

    Route::post('groups/{group}/students/bulk-create', [GroupController::class, 'bulkCreateStudents']);
    Route::patch('groups/{group}/students/bulk-move', [GroupController::class, 'bulkMoveStudents']);
    Route::delete('groups/{group}/students/bulk-delete', [GroupController::class, 'bulkDeleteStudents']);

    Route::post('groups/{group}/teachers', [GroupTeacherRoleController::class, 'store']);
    Route::delete('groups/{group}/teachers', [GroupTeacherRoleController::class, 'destroy']);
    Route::get('groups/{group}/teachers', [GroupTeacherRoleController::class, 'index']);

    // Teams
    Route::get('groups/{group}/teams', [TeamController::class, 'index']);
    Route::post('groups/{group}/teams', [TeamController::class, 'store']);
    Route::put('groups/{group}/teams/{team}', [TeamController::class, 'update']);
    Route::delete('groups/{group}/teams/{team}', [TeamController::class, 'destroy']);
    Route::post('groups/{group}/teams/{team}/members', [TeamController::class, 'addMembers']);
    Route::delete('groups/{group}/teams/{team}/members', [TeamController::class, 'removeMembers']);

    // Quran Records (Hifz / new / old / rabt)
    Route::get('students/{student}/quran-records', [QuranRecordController::class, 'studentList']);
    Route::delete('quran-records/bulk-delete', [QuranRecordController::class, 'bulkDestroy']);
    Route::patch('quran-records/draft/{quranRecord}', [QuranRecordController::class, 'updateDraft']);
    Route::apiResource('quran-records', QuranRecordController::class);

    // Repeats
    Route::get('repeats', [RepeatController::class, 'index']); // student list with repeat info
    Route::get('students/{student}/repeats', [RepeatController::class, 'repeatList']); // student repeat list

    Route::get('students/{student}/repeat-records', [RepeatRecordController::class, 'index']); // student repeat records list
    Route::post('students/{student}/repeat-records', [RepeatRecordController::class, 'store'])->name('repeat-record.store'); // add repeat to student
    Route::delete('repeat-records/bulk-delete', [RepeatRecordController::class, 'bulkDestroy']);
    Route::apiResource('repeat-records', RepeatRecordController::class)->only(['show', 'update', 'destroy']); // show, update, delete repeat record

    Route::get('repeat-settings', [RepeatSettingsController::class, 'show']);
    Route::put('repeat-settings', [RepeatSettingsController::class, 'update']);

    Route::get('students/{student}/repeats/{surah}', [StudentController::class, 'repeatSurah']); // repeat surah

    // Bot
    Route::get('bot/{group}/{column}/{day?}', [BotController::class, 'all']);

    // Achievements
    Route::apiResource('achievements', AchievementController::class);

    // Achievement Student
    Route::get('students/achievements', [StudentAchievementController::class, 'getGroupAchievements']);
    Route::post('students/{student}/achievements/{achievement}', [StudentAchievementController::class, 'store']);
    Route::apiResource('students.achievements', StudentAchievementController::class)->except(['store', 'show']);

    // Permissions
    Route::apiResource('permissions', PermissionController::class);
    Route::apiResource('students.permissions', StudentPermissionController::class)->only(['index', 'store']);

    // Students
    Route::get('students/available-in-time', [StudentController::class, 'getAvailableStudentsInTime']);
    Route::apiResource('students', StudentController::class);
    Route::get('students/{student}/logs', [StudentController::class, 'getStudentLogs']);
    Route::post('students/{student}/reda-info', [StudentController::class, 'getStudentRedaInfo']);
    Route::post('students/{student}/online-availability', [StudentController::class, 'setOnlineAvailability']);
    Route::post('students/{student}/redeem-coins', RedeemCoins::class);
    Route::post('students/{student}/grant-bonus-coins', GrantBonusCoins::class);

    // Promises
    Route::apiResource('students.promises', PromiseController::class);
    Route::get('students/{student}/promises/{promise}/done', [PromiseController::class, 'listCheckedItems']);
    Route::post('students/{student}/promises/{promise}/done', [PromiseController::class, 'checkPromise']);
    Route::delete('students/{student}/promises/{promise}/done', [PromiseController::class, 'uncheckPromise']);
    Route::get('promises/students', [PromiseController::class, 'listStudents']);

    // Surah
    Route::get('surahs', [QuranSurahController::class, 'index']);

    // Salah Nabi
    Route::get('salah-nabi/by-groups', [SalahNabiController::class, 'sumByGroups']);
    Route::get('salah-nabi/green-hearts', [SalahNabiController::class, 'greenHearts']);
    Route::apiResource('salah-nabi', SalahNabiController::class);

    // Normal Programs
    Route::get('normal-programs/by-student/{id}', [NormalProgramController::class, 'studentPrograms']);
    Route::apiResource('normal-programs', NormalProgramController::class);

    // Sila Programs
    Route::get('sila-programs/by-student/{id}', [SilaProgramController::class, 'studentPrograms']);
    Route::apiResource('sila-programs', SilaProgramController::class);

    // Live dashboard
    Route::get('sessions/summary/{group}', [SessionController::class, 'summary']);
    Route::apiResource('sessions', SessionController::class);

    // TruthProgram
    Route::get('truth-programs/by-student/{id}', [TruthProgramController::class, 'studentTruthPrograms']);
    Route::apiResource('truth-programs', TruthProgramController::class);

    // TruthTickets
    Route::get('truth-tickets/by-student/{id}', [TruthTicketController::class, 'studentTruthTickets']);
    Route::apiResource('truth-tickets', TruthTicketController::class);

    // Dynamic Programs
    Route::apiResource('dynamic-programs', DynamicProgramController::class);
    Route::get('dynamic-programs/{dynamicProgram}/assignments', [DynamicProgramController::class, 'assignments']);
    Route::post('dynamic-programs/{dynamicProgram}/assign', [DynamicProgramController::class, 'assign']);
    Route::get('dynamic-programs/{dynamicProgram}/students', [DynamicProgramController::class, 'students']);
    Route::get('dynamic-programs/{dynamicProgram}/team-stats', [DynamicProgramController::class, 'teamStats']);
    Route::get('dynamic-programs/{dynamicProgram}/students/{student}/submissions', [DynamicProgramController::class, 'studentSubmissions']);
    Route::patch('dynamic-program-submissions/{submission}', [DynamicProgramController::class, 'updateSubmission']);
    Route::delete('dynamic-program-submissions/{submission}', [DynamicProgramController::class, 'destroySubmission']);
    Route::get('students/{student}/dynamic-programs', [StudentDynamicProgramController::class, 'assigned']);
    Route::post('students/{student}/dynamic-programs/{dynamicProgram}/submit', [StudentDynamicProgramController::class, 'submit']);
    Route::get('students/{student}/dynamic-programs/{dynamicProgram}/today', [StudentDynamicProgramController::class, 'todaySubmission']);
    Route::get('students/{student}/dynamic-programs/{dynamicProgram}/stats', [StudentDynamicProgramController::class, 'stats']);

    // League
    Route::get('league-rounds/standing', [LeagueRoundController::class, 'standing']);
    Route::apiResource('league-rounds', LeagueRoundController::class);
    Route::apiResource('league-matches', LeagueMatchController::class)->only(['update', 'destroy']);

    // Reda
    Route::apiResource('reda-items', RedaItemController::class);
    Route::apiResource('reda-categories', RedaCategoryController::class);
    Route::apiResource('reda-sub-categories', RedaSubCategoryController::class);
    Route::post('reda-records/date/{date}', [RedaRecordController::class, 'store']);
    Route::put('reda-records/date/{date}', [RedaRecordController::class, 'updateDaysRecords']);
    Route::delete('reda-records/date/{date}', [RedaRecordController::class, 'destroyProgram']);

});
