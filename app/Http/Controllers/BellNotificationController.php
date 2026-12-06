<?php

namespace App\Http\Controllers;

use App\Models\BellNotification;
use Illuminate\Http\Request;

class BellNotificationController extends Controller
{
    // Список уведомлений для текущего пользователя (классного руководителя)
    public function index()
    {
        // Берем уведомления текущего пользователя и подгружаем связанное изменение звонков
        $notifications = BellNotification::where('user_id', auth()->id())
            ->with('change')
            ->orderBy('created_at', 'desc')
            ->get();
            
        return view('bells.notifications.index', compact('notifications'));
    }

    // Отметить как ознакомлен (кнопка)
    public function read(BellNotification $notification)
    {
        // Проверка безопасности: пользователь может прочитать только свое уведомление
        if ($notification->user_id !== auth()->id()) {
            abort(403, 'Доступ запрещен');
        }
        
        // Обновляем статус
        $notification->update([
            'is_read' => true,
            'read_at' => now()
        ]);
        
        return back()->with('success', 'Вы ознакомлены с изменением.');
    }
}