<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer('layouts.app', function (ViewInstance $view): void {
            $unreadCount = 0;

            if (Auth::check()) {
                $unreadCount = Notification::query()
                    ->forUser((int) Auth::id())
                    ->unread()
                    ->count();
            }

            $view->with('unreadNotificationCount', $unreadCount);
        });
    }
}
