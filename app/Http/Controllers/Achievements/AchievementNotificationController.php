<?php

namespace App\Http\Controllers\Achievements;

use App\Http\Controllers\Controller;
use App\Models\Achievements\AchievementNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class AchievementNotificationController extends Controller
{
    #[OA\Post(
        path: '/achievements/notifications/{notification}/read',
        summary: 'Отметить уведомление о достижении прочитанным',
        tags: ['Достижения'],
        parameters: [new OA\Parameter(name: 'notification', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Прочитано')]
    )]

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
