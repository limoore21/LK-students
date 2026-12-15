<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class ConfirmablePasswordController extends Controller
{
    #[OA\Get(
        path: '/confirm-password',
        summary: 'Форма подтверждения пароля',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    /**
     * Show the confirm password view.
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }
    #[OA\Post(
        path: '/confirm-password',
        summary: 'Подтверждение текущего пароля',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 302, description: 'Подтверждено')]
    )]
    /**
     * Confirm the user's password.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
