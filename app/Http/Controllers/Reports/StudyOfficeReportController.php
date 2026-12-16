<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StudyOfficeReportController extends Controller
{
    public function index()
    {
        return view('study-office.reports.index');
    }

    public function show($id)
    {
        return view('study-office.reports.show');
    }

    public function resolve(Request $request, $id)
    {
        return redirect()->route('study-office.reports.index')->with('success', 'Резолюция вынесена');
    }
}