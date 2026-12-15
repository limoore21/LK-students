<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\Journal\SignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class DaySignatureController extends Controller
{
    public function __construct(
        private readonly SignatureService $signatureService
    ) {
    }
    #[OA\Post(
        path: '/journal/day-signatures',
        summary: 'Подписание дня в журнале (старшина / админ)',
        tags: ['Журнал'],
        responses: [new OA\Response(response: 302, description: 'День подписан')]
    )]

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'date' => ['required', 'date'],
        ]);

        $group = Group::findOrFail((int) $validated['group_id']);

        // Проверяем не только роль, но и доступ к группе
        Gate::authorize('signDay', $group);

        $level = match ($request->user()->role) {
            'sergeant' => SignatureService::LEVEL_SERGEANT,
            'commander', 'admin' => SignatureService::LEVEL_COMMANDER,
            default => abort(403),
        };

        $this->signatureService->sign(
            actor: $request->user(),
            groupId: $group->id,
            date: $validated['date'],
            level: $level,
        );

        return back()->with('status', 'Учебный день подписан.');
    }
}
