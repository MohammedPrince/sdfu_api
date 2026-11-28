<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\View\Composers\AdminTopbarComposer;
use Laravel\Sanctum\Sanctum;
use Illuminate\Support\Facades\Schema;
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
        Schema::defaultStringLength(191);

        // Throttles Sanctum's per-request last_used_at UPDATE
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // Notifications bell in the admin top bar
        View::composer('admin.layouts.app', AdminTopbarComposer::class);
    }
}
