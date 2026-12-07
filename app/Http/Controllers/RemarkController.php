<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRemarkRequest;
use App\Models\Group;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Journal\RemarkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RemarkController extends Controller
{
    private const ALLOWED_ROLES = ['sergeant', 'curator', 'commander', 'admin'];

    public function __construct(
        private readonly RemarkService $remarkService
    ) {
    }

    public function index(Request $request): View
    {
        abort_unless(in_array($request->user()->role, self::ALLOWED_ROLES, true), 403);

        $groups = Group::query()->orderBy('name')->get();
        $selectedGroupId = $request->integer('group_id') ?: null;
        $selectedUserId = $request->integer('user_id') ?: null;

        $cadets = $selectedGroupId
            ? User::query()
                ->whereIn('id', StudentProfile::query()
                    ->where('group_id', $selectedGroupId)
                    ->select('user_id'))
                ->orderBy('name')
                ->get()
            : collect();

        $remarks = $this->remarkService
            ->filtered($selectedGroupId, $selectedUserId)
            ->get();

        return view('journal.remarks', [
            'groups' => $groups,
            'cadets' => $cadets,
            'remarks' => $remarks,
            'selectedGroupId' => $selectedGroupId,
            'selectedUserId' => $selectedUserId,
        ]);
    }

    public function store(StoreRemarkRequest $request): RedirectResponse
    {
        $this->remarkService->create($request->user(), $request->validated());

        return back()->with('status', 'Замечание добавлено.');
    }
}