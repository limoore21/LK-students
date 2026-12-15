<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class EmailVerificationPromptController extends Controller
{
    #[OA\Get(
        path: '/verify-email',
        summary: 'Уведомление о необходимости подтвердить email',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email');
    }
}
