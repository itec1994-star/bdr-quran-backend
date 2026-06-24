<?php

namespace App\Http\Controllers;

use App\Events\UpdateDashboard;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $all = $request->all ?? false;
        $sessions = Session::query();
        if (! $all) {
            $sessions->where('status', 'active')->orWhere('status', 'paused');
        }

        return response()->json($sessions->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'duration' => 'required|integer',
            'group' => 'required|string',
            'students' => 'required|array',
            'start' => 'date_format:"H:i"',
        ]);

        if (Session::query()
            ->where('group', $validated['group'])
            ->where('status', '!=', 'ended')
            ->exists()
        ) {
            return response()->json(['message' => 'non-ended session exists for this group'], 422);
        }

        $start = now();
        if (array_key_exists('start', $validated)) {
            $start = Carbon::now('+03:00')->set([
                'minute' => intval(explode(':', (string) $validated['start'])[1]),
                'hour' => intval(explode(':', (string) $validated['start'])[0]),
            ])->timezone('UTC');
        }

        $session = Session::query()->create([
            'start_date' => $start,
            'duration' => $validated['duration'],
            'group' => $validated['group'],
            'students' => $validated['students'],
        ]);

        return response()->json($session, 201);
    }

    public function show(Session $session)
    {
        $session->checkIfEnded();
        $session['result'] = [
            'new_pages' => $session->newPages(),
            'repeat_pages' => $session->repeatPages(),
            'top_new' => $session->topNew(),
            'top_new_ijaza' => $session->topNewIjaza(),
            'top_repeat' => $session->topRepeat(),
            'seventh_corner' => $session->seventhCorner(),
            'top_seventh_corner' => $session->topSeventhCorner(),
            'zero' => $session->zero(),
        ];
        $session['logs'] = $session->logs();

        return response()->json($session);
    }

    public function update(Request $request, Session $session)
    {
        $request->validate(['status' => 'required|in:active,paused,ended']);
        switch ($request->status) {
            case 'paused':
                $session->end_date = now();
                $session->status = 'paused';
                $session->save();
                break;
            case 'ended':
                $session->end_date = now();
                $session->status = 'ended';
                $session->save();

                return $this->show($session);
            case 'active':
                if ($session->status == 'paused') {
                    $session->status = 'active';
                    $session->duration += Carbon::parse($session->end_date)->diffInMinutes(now());
                    $session->end_date = null;
                }
                if ($request->students) {
                    $session->students = $request->students;
                }
                if ($request->duration) {
                    $session->duration += $request->duration;
                }
                $session->save();
                break;
        }
        event(new UpdateDashboard($session->group, Carbon::parse($session->start_date)->toDateString()));

        return response()->json($session);
    }

    public function destroy(Session $session)
    {
        $session->delete();

        return response(true, 200);
    }

    public function summary(Request $request, string $group)
    {
        $date = $request->date ?? Carbon::now()->toDateString();

        $session = new Session;
        $session->group = $group;
        $session->students = Session::query()->where('group', $group)
            ->whereDate('start_date', $date)
            ->orderBy('start_date', 'desc')
            ->first()
            ->students;
        $session->start_date = $date;
        $session->duration = 24 * 60;
        $session->status = 'ended';

        return $this->show($session);
    }
}
