<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Migrations\Migrator;

class MigrationPathProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->afterResolving(Migrator::class, function (Migrator $migrator) {
            $path = database_path('migrations');
            $directories = glob($path . '/*', GLOB_ONLYDIR);

            foreach ($directories as $directory) {
                $migrator->path($directory);
            }
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
