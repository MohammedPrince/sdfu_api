<?php

namespace App\Providers;

use App\View\Composers\AdminTopbarComposer;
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

        // Notifications bell in the admin top bar
        View::composer('admin.layouts.app', AdminTopbarComposer::class);
    }
}
