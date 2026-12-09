<?php

namespace App\Http\Controllers;

use App\Services\Journal\SignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DaySignatureController extends Controller
{
    public function __construct(
        private readonly SignatureService $signatureService
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'group_id' => ['required', 'integer', 'exists:study_groups,id'],
            'date' => ['required', 'date'],
        ]);

        $level = match ($request->user()->role) {
            'sergeant' => SignatureService::LEVEL_SERGEANT,
            'commander', 'admin' => SignatureService::LEVEL_COMMANDER,
            default => abort(403),
        };

        $this->signatureService->sign(
            actor: $request->user(),
            groupId: (int) $validated['group_id'],
            date: $validated['date'],
            level: $level,
        );

        return back()->with('status', 'Учебный день подписан.');
    }
}