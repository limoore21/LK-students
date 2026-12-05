<?php

namespace App\Http\Controllers;

use App\Models\Request as DocumentRequest;
use Illuminate\View\View;

class StudyOfficeRequestController extends Controller
{
    /**
     * Список всех заявок для сотрудника учебного отделения
     */
    public function index(): View
    {
        // Подгружаем тип документа и профиль курсанта через связь user.profile
        $requests = DocumentRequest::with(['documentType', 'user.profile'])
            ->latest()
            ->get();

        return view('study-office.requests.index', compact('requests'));
    }
}
