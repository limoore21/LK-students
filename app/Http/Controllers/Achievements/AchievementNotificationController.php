<?php

namespace App\Http\Controllers\Achievements;

use App\Http\Controllers\Controller;
use App\Models\Achievements\AchievementNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AchievementNotificationController extends Controller
{
    public function markRead(
        Request $request,
        AchievementNotification $notification
    ): RedirectResponse {
        abort_unless(
            (int) $notification->user_id === (int) $request->user()->id,
            403
        );

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        return back();
    }
}
