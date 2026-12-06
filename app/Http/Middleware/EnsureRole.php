<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // Если пользователь не авторизован или его роль не совпадает
        if (!auth()->check() || auth()->user()->role !== $role) {
            abort(403, 'У вас нет прав для этого действия.');
        }

        return $next($request);
    }
}