<?php

namespace App\Http\Controllers\SurveyAndSuggestions\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\SurveyAndSuggestions\CreateSurveyRequest;
use App\Http\Requests\SurveyAndSuggestions\ValidateRoleRequest;
use App\Services\SurveyAndSuggestions\SurveyService;
use App\Models\SurveyAndSuggestions\AppealSurvey;
use App\Models\SurveyAndSuggestions\AppealSurveyAnswer;
use App\Models\SurveyAndSuggestions\AppealSurveyVariation;
use Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

class SurveyController extends Controller
{
    protected SurveyService $surveyService;

    public function __construct(SurveyService $surveyService)
    {
        $this->surveyService = $surveyService;
    }
    #[OA\Post(
        path: '/appeals/create-survey',
        summary: 'Создание нового опроса',
        tags: ['Опросы и предложения'],
        responses: [new OA\Response(response: 302, description: 'Опрос создан')]
    )]

    // Создание опроса
    public function create(CreateSurveyRequest $request) {
        $payload = $request->validated();

        $userId = Auth::user()->id;
        $payload['user_id'] = $userId;

        DB::transaction(function () use ($payload) {
            $lastInsertId = AppealSurvey::create($payload)->id;

            // $variationData = array_map(
            //     fn(string $variation) => ['content' => $variation],
            //     $payload['variations']
            // );

            $variationData = array_map(
               fn(string $variation) => [
                  'content' => $variation,
                  'appeal_survey_id' => $lastInsertId,
               ],
               $payload['variations'],
            );

            AppealSurveyVariation::insert($variationData);
        });

        return redirect()->route('appeals.index')->with('success_message', 'Опрос создан');
    }
    #[OA\Get(
        path: '/appeals/surveys/{id}/show',
        summary: 'Просмотр карточки опроса и результатов',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]

    public function show(Request $request, int $id) {
        $userId = Auth::id();

        $data = $this->surveyService->getShowData($id, $userId);

        $canModerate = in_array(Auth::user()->role ?? '', ['curator', 'admin', 'study_office'], true);

        return view('survey_and_suggestions.show', [
            'appeal' => $data['survey'],
            'isPoll' => true,
            'variations' => $data['variations'],
            'totalVotes' => $data['totalVotes'],
            'showResults' => $data['showResults'],
            'userVotedId' => $data['userVotedId'],
            'canModerate' => $canModerate,
        ]);
    }
    #[OA\Post(
        path: '/appeals/surveys/{id}/vote',
        summary: 'Голосование в опросе',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Голос учтён')]
    )]

    // Голосование в опросе
    public function vote(Request $request, $id) {
        $userId = Auth::id();

        $canVote = $this->surveyService->canVote($id, $userId);
        if (!$canVote['can']) {
            return back()->with('error', $canVote['message']);
        }

        $data = $request->validate([
            'answer_variant_id' => ['required', 'integer', function ($attribute, $value, $fail) use ($id) {
                $validation = $this->surveyService->validateVariant($id, $value);
                if (!$validation['valid']) {
                    $fail('Выбранный вариант ответа не относится к этому опросу.');
                }
            }],

        ]);

        DB::transaction(function () use ($userId, $data, $id) {
            $this->surveyService->vote($id, $userId, $data['answer_variant_id']);
        });

        return redirect()->route('appeals.surveys.show', ['id' => $id])
            ->with('success', 'Ваш голос учтён.');
    }
    #[OA\Get(
        path: '/appeals/surveys/{id}/export-pdf',
        summary: 'Экспорт результатов опроса в PDF',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 200, description: 'PDF файл')]
    )]

    public function export_to_pdf(Request $request, int $surveyId) {
        $userId = Auth::id();

        $data = $this->surveyService->getShowData($surveyId, $userId);

        $viewData = [
            'appeal' => $data['survey'],
            'totalVotes' => $data['totalVotes'],
            'variations' => $data['variations'],
        ];
        $pdf = Pdf::loadView('survey_and_suggestions.pdf', $viewData);

        return $pdf->stream('survey_and_suggestions.pdf');
    }
    #[OA\Get(
        path: '/appeals/surveys/{id}/delete',
        summary: 'Удаление опроса',
        tags: ['Опросы и предложения'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [new OA\Response(response: 302, description: 'Удалено')]
    )]

    public function delete(ValidateRoleRequest $request, int $id) {
        $request->validated();

        AppealSurvey::destroy($id);

        return redirect()->route('appeals.index')->with('success_message', 'Опрос удален');
    }
}
