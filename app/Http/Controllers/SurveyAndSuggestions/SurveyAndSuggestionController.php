<?php

namespace App\Http\Controllers\SurveyAndSuggestions;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SurveyAndSuggestionController extends Controller
{
    public function index(Request $request) {
        $text = "Здаров";

        return view('survey_and_suggestions.index')->with('msg', $text);
    }
}
