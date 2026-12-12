<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        return view('notifications.index');
    }

    public function markAsRead($id)
    {
        return redirect()->back()->with('success', 'Уведомление отмечено как прочитанное');
    }

    public function markAllAsRead()
    {
        return redirect()->back()->with('success', 'Все уведомления отмечены как прочитанные');
    }
}