<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        /**
         * Управление расписанием экзаменов и диф. зачётов.
         * Роли берутся из enum-поля `role` таблицы `users`.
         */
        Gate::define('manage-schedules', function ($user): bool {
            return in_array($user->role, ['study_office', 'admin'], true);
        });
    }
}
