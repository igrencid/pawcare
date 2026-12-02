<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('components.pagination');
        \Illuminate\Support\Facades\Gate::define('manage-staff', function (\App\Models\User $user): bool {
            $ids = config('pawcare_access.staff_manager_ids', []);
            return $user->isAdmin() && ($ids === [] || in_array((string)$user->id, $ids, true));
        });
        if ($this->app->environment('production') && parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::forceScheme('https');
        }
    }
}
