<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use OpenApi\Attributes as OA;

class ScheduleController extends Controller
{

#[OA\Get(
    path: '/schedules/schedule',
    summary: 'Расписание экзаменов',
    tags: ['Расписание и звонки'],
    responses: [new OA\Response(response: 200, description: 'OK')]
)]

public function index()
    {
        $schedules = Schedule::with('subject', 'group', 'teacher', 'room')->get();
        return view('schedules.schedule', compact('schedules'));
    }
}
