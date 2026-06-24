<?php

namespace App\Http\Controllers;

use App\Models\Achievement;
use Illuminate\Http\Request;

class AchievementController extends Controller
{
    public function index()
    {
        return Achievement::all();
    }

    public function store(Request $request)
    {
        // store new achievement
        $achievement = new Achievement;
        $achievement->name = $request->name;
        $achievement->description = $request->description;
        $achievement->type = $request->type;
        $achievement->save();

        return true;
    }

    public function show($id)
    {
        // return achievement as json
        return response()->json(Achievement::find($id));
    }

    public function update(Request $request, $id)
    {
        // update an achievement
        $achievement = Achievement::find($id);
        $achievement->name = $request->input('name');
        $achievement->description = $request->input('description');
        $achievement->type = $request->input('type');
        $achievement->save();

        return true;
    }

    public function destroy($id)
    {
        // delete an achievement by id
        $achievement = Achievement::find($id);
        $achievement->delete();

        return true;
    }
}
