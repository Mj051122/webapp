<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::before(function ($user, string $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        $compiledViewsPath = storage_path('framework/views');

        if (! is_dir($compiledViewsPath) || ! is_writable($compiledViewsPath)) {
            Log::warning('Laravel compiled views directory is not writable.', [
                'path' => $compiledViewsPath,
                'hint' => 'On Windows/XAMPP, give storage/ and bootstrap/cache/ full write permissions for the Apache/PHP process user.',
            ]);
        }
    }
}
