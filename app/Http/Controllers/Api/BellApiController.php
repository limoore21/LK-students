<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bells\BellScheduleTemplate;
use App\Models\Bells\BellChange;
use App\Models\Bells\BellNotification;
use Illuminate\Http\JsonResponse;

class BellApiController extends Controller
{
    public function templates(): JsonResponse
    {
        return response()->json(
            BellScheduleTemplate::with('slots')->get()
        );
    }

    public function changes(): JsonResponse
    {
        return response()->json(
            BellChange::with('template')
                ->orderByDesc('change_date')
                ->get()
        );
    }

    public function notifications(): JsonResponse
    {
        return response()->json(
            BellNotification::where('user_id', auth()->id())
                ->with('change')
                ->orderByDesc('created_at')
                ->get()
        );
    }
}