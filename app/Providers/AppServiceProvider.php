<?php

namespace App\Providers;

use App\Models\User;
use App\Services\BrandingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        Gate::define('admin', function (User $user) {
            return $user->role == 'admn' and $user->status == 'accepted';
        });
        Gate::define('same', function (User $user, User $curr_user) {
            return $user->id == $curr_user->id;
        });
        Gate::define('staff', function (User $user) {
            return in_array($user->role, ['admn', 'sensei']) and $user->status == 'accepted';
        });

        View::composer('*', function ($view) {
            $view->with('branding', app(BrandingService::class)->shared());
        });
    }
}
