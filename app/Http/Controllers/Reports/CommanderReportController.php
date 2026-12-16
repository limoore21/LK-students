<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CommanderReportController extends Controller
{
    public function index()
    {
        return view('commander.reports.index');
    }

    public function show($id)
    {
        return view('commander.reports.show');
    }

    public function approve(Request $request, $id)
    {
        return redirect()->route('commander.reports.index')->with('success', 'Рапорт согласован');
    }

    public function return(Request $request, $id)
    {
        return redirect()->route('commander.reports.index')->with('success', 'Рапорт возвращён');
    }
}