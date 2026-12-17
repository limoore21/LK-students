<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Debts\Debt;
use Illuminate\Http\Request;

class DebtController extends Controller
{
    public function index()
    {
        if (auth()->user()->role === 'user') {
            $debts = Debt::with(['student', 'subject'])
                        ->where('student_id', auth()->id())
                        ->latest()
                        ->get();
        } else {
            $debts = Debt::with(['student', 'subject'])->latest()->get();
        }

        return response()->json($debts)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
    }

    public function show(Debt $debt)
    {
        if (auth()->user()->role === 'user' && $debt->student_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
        }

        return response()->json($debt->load(['student', 'subject']))->setEncodingOptions(JSON_UNESCAPED_UNICODE);
    }

    public function store(Request $request)
    {
        if (auth()->user()->role === 'user') {
            return response()->json(['message' => 'Forbidden'], 403)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
        }

        $data = $request->validate([
            'student_id' => 'required|exists:users,id',
            'subject_id' => 'required|exists:subjects,id',
            'description' => 'required|string',
            'status' => 'required|in:open,rescheduled,pending_review,closed',
        ]);

        $data['created_by'] = auth()->id();
        $debt = Debt::create($data);

        return response()->json($debt, 201)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
    }

    public function update(Request $request, Debt $debt)
    {
        if (auth()->user()->role === 'user') {
            return response()->json(['message' => 'Forbidden'], 403)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
        }

        $data = $request->validate([
            'description' => 'sometimes|required|string',
            'status' => 'sometimes|required|in:open,rescheduled,pending_review,closed',
        ]);

        $debt->update($data);

        return response()->json($debt)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Debt $debt)
    {
        if (auth()->user()->role === 'user') {
            return response()->json(['message' => 'Forbidden'], 403)->setEncodingOptions(JSON_UNESCAPED_UNICODE);
        }

        $debt->delete();

        return response()->json(['message' => 'Deleted'])->setEncodingOptions(JSON_UNESCAPED_UNICODE);
    }
}