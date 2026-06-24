<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateTruthProgramRequest;
use App\Http\Requests\UpdateTruthProgramRequest;
use App\Models\RepeatRecord;
use App\Models\Student;
use App\Models\TruthProgram;
use App\Models\TruthTicket;
use App\Services\QuranRecordService;
use App\Services\RepeatRecordService;
use Carbon\Carbon;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TruthProgramController extends Controller
{
    protected $quranRecordService;
    protected $repeatRecordService;

    public function __construct()
    {
        $this->quranRecordService = new QuranRecordService;
        $this->repeatRecordService = new RepeatRecordService;
    }

    public function index(Request $request)
    {
        $group = $request->group;
        $from = $request->from;
        $to = $request->to;

        $filterByDate = function ($query) use ($from, $to): void {
            $query->when($from && $to, function ($query) use ($from, $to): void {
                $query->whereBetween('date', [$from, $to]);
            });
        };

        $query = Student::query();
        $query->when($group, function ($query) use ($group): void {
            $query->where('group', $group);
        });
        $query->with(['truthPrograms' => $filterByDate]);
        $students = $query->get();

        $students->each(function (Student $student): void {
            $student['truth_programs_count'] = $student->truthPrograms->count();

            $student->unsetRelation('truthPrograms');
        });

        return $students;
    }

    public function store(CreateTruthProgramRequest $data)
    {
        /** @var Student $teacher */
        $teacher = auth()->user();
        $target = Student::query()->find($data['student_id']);
        if (! teacher_can_add_to_student_group($teacher, $target)) {
            return response()->json([
                'message' => 'You are not allowed to add records for this student\'s group.',
            ], 403);
        }
        if (Student::query()->find($data['student_id'])->truthPrograms()->where('date', $data['date'])->exists()) {
            return response()->json(['message' => 'لديك برنامج آخر بنفس التاريخ'], 422);
        }
        // create records in records table and repeats table using the data in $data
        $prepHifzData = $data['prep_hifz_records'];
        $prepHifzRecords = collect($this->quranRecordService->create($prepHifzData));
        // create records in repeats table using the data in $data
        $prepRepeatData = $data['prep_repeat_records'];
        $prepRepeatRecords = collect($this->repeatRecordService->create($prepRepeatData, $data['student_id']));
        $quranicPrayerRepeatData = $data['quranic_prayer_repeat_records'];
        $quranicPrayerRepeatRecords = collect($this->repeatRecordService->create($quranicPrayerRepeatData, $data['student_id']));
        // get the ids of created records
        $prepHifzRecordsIds = $prepHifzRecords->pluck('id')->toArray();
        $prepRepeatRecordsIds = $prepRepeatRecords->pluck('id')->toArray();
        $quranicPrayerRepeatRecordsIds = $quranicPrayerRepeatRecords->pluck('id')->toArray();
        // create truth program
        $truthProgram = new TruthProgram;
        $truthProgram->date = $data['date'];
        $truthProgram->tarteel_pages = $data['tarteel_pages'];
        $truthProgram->online_ini = $data['online_ini'];
        $truthProgram->student_id = $data['student_id'];
        $truthProgram->quranic_prayer_r_number = $data['quranic_prayer_r_number'];
        $truthProgram->prep_time = $data['prep_time'];
        $truthProgram->prep_hifz_records_ids = $prepHifzRecordsIds;
        $truthProgram->prep_repeat_records_ids = $prepRepeatRecordsIds;
        $truthProgram->quranic_prayer_repeat_records_ids = $quranicPrayerRepeatRecordsIds;
        $truthProgram->quranic_prayer_pages = $data['quranic_prayer_pages'] ?: $quranicPrayerRepeatRecords->sum(fn (RepeatRecord $record) => $record->pages());
        $truthProgram->save();
        // create situations
        $truthProgram->truthSituations()->createMany($data['truth_situations']);
        // create lost times
        $truthProgram->truthLostTime()->create($data['truth_lost_time']);
        // create normal program
        $truthProgram->truthNormalProgram()->create($data['truth_normal_program']);
        // tickets is calculated here
        $tickets = TruthTicket::addFromProgram($truthProgram);
        $truthProgram['tickets'] = $tickets;

        return $truthProgram;
    }

    public function show(TruthProgram $truthProgram)
    {
        $showedTruthProgram = $truthProgram->load('truthSituations', 'truthLostTime', 'truthNormalProgram');
        // get ids of quranic prayer repeat records, prep repeat records, and prep hifz records
        $quranicPrayerRepeatRecordsIds = $showedTruthProgram->quranic_prayer_repeat_records_ids;
        $prepRepeatRecordsIds = $showedTruthProgram->prep_repeat_records_ids;
        $prepHifzRecordsIds = $showedTruthProgram->prep_hifz_records_ids;
        // foreach id, get quranic prayer repeat records, prep repeat records, and prep hifz records
        $prepRepeatRecords = $this->repeatRecordService->getRepeatRecordsByIds($prepRepeatRecordsIds);
        $quranicPrayerRepeatRecords = $this->repeatRecordService->getRepeatRecordsByIds($quranicPrayerRepeatRecordsIds);
        $prepHifzRecords = $this->quranRecordService->getQuranRecordsByIds($prepHifzRecordsIds);
        // add quranic prayer repeat records, prep repeat records, and prep hifz records to the showed truth program
        $showedTruthProgram['quranic_prayer_repeat_records'] = $quranicPrayerRepeatRecords;
        $showedTruthProgram['prep_repeat_records'] = $prepRepeatRecords;
        $showedTruthProgram['prep_hifz_records'] = $prepHifzRecords;

        return $showedTruthProgram;
    }

    public function update(UpdateTruthProgramRequest $data, TruthProgram $truthProgram)
    {
        $data = $data->validated();

        if (Carbon::parse($truthProgram->date)->notEqualTo($data['date']) &&
            $truthProgram->student()->first()->truthPrograms()->where('date', $data['date'])->exists()) {
            return response()->json(['message' => 'لديك برنامج آخر بنفس التاريخ'], 422);
        }

        DB::transaction(function () use ($data, &$truthProgram): void {
            $prepHifzData = collect($data['prep_hifz_records']);
            $created = $this->quranRecordService->create($prepHifzData->whereNull('id')->values()->all());
            $newPrepHifzRecordsIds = array_column($created, 'id');
            foreach ($prepHifzData as $datum) {
                $id = $datum['id'] ?? null;
                if ($id) {
                    $newPrepHifzRecordsIds[] = $id;
                    unset($datum['id']);
                    $this->quranRecordService->update($id, $datum);
                }
            }
            $toDelete = collect($truthProgram->prep_hifz_records_ids)
                ->diff($prepHifzData->whereNotNull('id')->pluck('id')->toArray());
            $toDelete = $this->quranRecordService->getQuranRecordsByIds($toDelete)->where('status', 'draft')->pluck('id');
            foreach ($toDelete as $recordId) {
                $this->quranRecordService->delete($recordId);
            }
            $prepRepeatData = collect($data['prep_repeat_records']);
            $created = $this->repeatRecordService->create($prepRepeatData->whereNull('date')->values()->all(), $truthProgram->student_id);
            $newPrepRepeatRecordsIds = $created->pluck('id')
                ->concat($prepRepeatData->whereNotNull('date')->pluck('id'))->toArray();
            $toDelete = collect($truthProgram->prep_repeat_records_ids)
                ->diff($prepRepeatData->whereNotNull('date')->pluck('id')->toArray());
            $toDelete = $this->repeatRecordService->getRepeatRecordsByIds($toDelete)->where('status', 'draft')->pluck('id');
            foreach ($toDelete as $recordId) {
                $this->repeatRecordService->delete($recordId);
            }
            $quranicPrayerRepeatData = collect($data['quranic_prayer_repeat_records']);
            $created = $this->repeatRecordService->create($quranicPrayerRepeatData->whereNull('date')->values()->all(), $truthProgram->student_id);
            $newQuranicPrayerRepeatRecordsIds = $created->pluck('id')
                ->concat($quranicPrayerRepeatData->whereNotNull('date')->pluck('id'))->toArray();
            $toDelete = collect($truthProgram->quranic_prayer_repeat_records_ids)
                ->diff($quranicPrayerRepeatData->whereNotNull('date')->pluck('id')->toArray());
            $toDelete = $this->repeatRecordService->getRepeatRecordsByIds($toDelete)->where('status', 'draft')->pluck('id');
            foreach ($toDelete as $recordId) {
                $this->repeatRecordService->delete($recordId);
            }
            $truthProgram->date = $data['date'];
            $truthProgram->tarteel_pages = $data['tarteel_pages'];
            $truthProgram->online_ini = $data['online_ini'];
            $truthProgram->quranic_prayer_r_number = $data['quranic_prayer_r_number'];
            $truthProgram->prep_time = $data['prep_time'];
            $truthProgram->prep_hifz_records_ids = $newPrepHifzRecordsIds;
            $truthProgram->prep_repeat_records_ids = $newPrepRepeatRecordsIds;
            $truthProgram->quranic_prayer_repeat_records_ids = $newQuranicPrayerRepeatRecordsIds;
            $truthProgram->quranic_prayer_pages = $data['quranic_prayer_pages'] ?: $created->sum(fn (RepeatRecord $record) => $record->pages());
            $truthProgram->save(); // update situations
            $truthProgram->truthSituations()->delete();
            $truthProgram->truthSituations()->createMany($data['truth_situations']); // update lost times
            $truthProgram->truthLostTime()->delete();
            $truthProgram->truthLostTime()->create($data['truth_lost_time']); // update normal program
            $truthProgram->truthNormalProgram()->delete();
            $truthProgram->truthNormalProgram()->create($data['truth_normal_program']); // tickets is calculated here
            $truthProgram->truthTickets()->delete();
            $tickets = TruthTicket::addFromProgram($truthProgram);
            $truthProgram['tickets'] = $tickets;
        });

        return $truthProgram;
    }

    public function destroy(TruthProgram $truthProgram)
    {
        $this->quranRecordService->bulkDelete($truthProgram->prep_hifz_records_ids);
        $this->repeatRecordService->bulkDelete($truthProgram->prep_repeat_records_ids);
        $this->repeatRecordService->bulkDelete($truthProgram->quranic_prayer_repeat_records_ids);
        $truthProgram->delete();

        return $truthProgram;
    }

    // list truthProgram by student_id
    public function studentTruthPrograms(int $student_id)
    {
        $programs = TruthProgram::query()->where('student_id', $student_id)->get();
        $tickets = $programs->sum('tickets')
            + TruthTicket::query()->where('student_id', $student_id)->whereNull('truth_program_id')->sum('tickets');

        return [
            'stats' => [
                'tickets' => $tickets,
            ],
            'list' => $programs,
        ];
    }

    private function calculateFromToByWeek($startDay, $week): array
    {
        $date = new DateTimeImmutable;
        $day = $date->format('N');
        if ($day < $startDay) {
            $date = $date->modify('-1 week');
        }
        $date = $date->modify('-' . $week . ' weeks');
        $date = $date->modify('+' . ($startDay - $day) . ' days');
        $from = $date->format('Y-m-d');
        $to = $date->modify('+6 days')->format('Y-m-d');

        return [$from, $to];
    }
}
