<?php

namespace App\Http\Controllers\Bells;

use App\Http\Controllers\Controller;
use App\Models\Bells\BellNotification;
use Illuminate\Http\Request;

class BellNotificationController extends Controller
{
    public function index()
    {
        $notifications = BellNotification::where('user_id', auth()->id())
            ->with('change')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('bells.notifications.index', compact('notifications'));
    }

    public function read(BellNotification $notification)
    {
        // Отмечаем как прочитанное
        $notification->update([
            'is_read' => true,
            'read_at' => now()
        ]);
        
        return back()->with('success', 'Вы ознакомлены с изменением расписания.');
    }
}