<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile; // <-- 1. Добавь этот use
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use OpenApi\Attributes as OA;

class RegisteredUserController extends Controller
{
    #[OA\Get(
        path: '/register',
        summary: 'Форма регистрации нового пользователя',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 200, description: 'OK')]
    )]
    public function create(): View
    {
        return view('auth.register');
    }
    #[OA\Post(
        path: '/register',
        summary: 'Регистрация нового пользователя',
        tags: ['Аутентификация'],
        responses: [new OA\Response(response: 302, description: 'Успешная регистрация')]
    )]

     public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
        ]);

        StudentProfile::create([
            'user_id' => $user->id,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
