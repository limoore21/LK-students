<?php

namespace App\Http\Controllers;

use App\Models\Schedule\Schedule;

class ScheduleController extends Controller
{
    public function index()
    {
        $schedules = Schedule::with('subject', 'group', 'teacher', 'room')->get();
        return view('schedules.schedule', compact('schedules'));
    }
}
