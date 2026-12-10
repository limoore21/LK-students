<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Проверка роли пользователя.
     * Поддерживает несколько ролей: route middleware 'role:study_office,admin'.
     * Псевдоним 'staff' = учебная часть + администратор.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = [];

        foreach ($roles as $role) {
            $allowed = array_merge($allowed, array_filter(array_map('trim', explode(',', $role))));
        }

        if (in_array('staff', $allowed, true)) {
            $allowed = array_merge($allowed, ['study_office', 'admin']);
        }

        $userRole = $request->user()?->role;

        if ($request->user() === null || ! in_array($userRole, $allowed, true)) {
            abort(403, 'У вас нет прав для доступа к этой странице.');
        }

        return $next($request);
    }
}
