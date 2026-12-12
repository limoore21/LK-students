<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CuratorReportController extends Controller
{
    public function index()
    {
        return view('curator.reports.index');
    }

    public function show($id)
    {
        return view('curator.reports.show');
    }

    public function approve(Request $request, $id)
    {
        return redirect()->route('curator.reports.index')->with('success', 'Рапорт согласован');
    }

    public function return(Request $request, $id)
    {
        return redirect()->route('curator.reports.index')->with('success', 'Рапорт возвращён');
    }
}