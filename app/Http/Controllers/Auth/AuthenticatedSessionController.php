<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class AuthenticatedSessionController extends Controller
{
    #[OA\Get(
        path: '/login',
        summary: 'Форма входа в систему',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }
    #[OA\Post(
        path: '/login',
        summary: 'Аутентификация пользователя',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 302, description: 'Вход выполнен')]
    )]
    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    #[OA\Post(
        path: '/logout',
        summary: 'Выход из системы',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 302, description: 'Выход выполнен')]
    )]

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
