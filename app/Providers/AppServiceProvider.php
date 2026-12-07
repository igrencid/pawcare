<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\App\Services\BusinessSettings::class);
    }

    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::defaultView('components.pagination');
        \Illuminate\Support\Facades\Gate::define('manage-staff', function (\App\Models\User $user): bool {
            $ids = config('pawcare_access.staff_manager_ids', []);
            // HTTPS production must explicitly select staff managers; retain local compatibility.
            $localFallback = $ids === [] && !($this->app->environment('production') && parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https');
            return $user->isAdmin() && ($localFallback || in_array((string)$user->id, $ids, true));
        });
        \Illuminate\Support\Facades\Gate::define('manage-refunds', function (\App\Models\User $user): bool {
            $ids = config('pawcare_access.finance_manager_ids', []);
            if (!$user->isAdmin()) return false;
            if ($ids !== []) return in_array((string)$user->id, $ids, true);
            return !$this->app->environment('production') && $user->can('manage-staff');
        });
        if ($this->app->environment('production') && parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::forceScheme('https');
        }
    }
}
