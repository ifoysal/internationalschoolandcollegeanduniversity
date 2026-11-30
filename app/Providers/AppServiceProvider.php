<?php

namespace App\Providers;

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
        \Illuminate\Support\Facades\View::composer('layouts.public', function ($view) {
            $view->with('tickerAnnouncement', \App\Models\Announcement::published()
                ->whereNull('campus_id')
                ->latest('published_at')
                ->first());
            $view->with('siteInstitution', \App\Models\Institution::first());
            $view->with('siteCampus', \App\Models\Campus::where('status', 'active')->orderBy('code')->first());
        });
    }
}
