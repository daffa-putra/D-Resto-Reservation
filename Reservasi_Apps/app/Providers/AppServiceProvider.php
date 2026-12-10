<?php

namespace App\Providers;

use App\Models\Reservation;
use Illuminate\Support\Facades\URL;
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
        // TLS berhenti di Cloudflare Tunnel; container hanya menerima HTTP.
        // Paksa semua URL yang digenerate (form action, asset, redirect)
        // memakai https saat production agar tidak ada submit http://.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Shared navbar data for the admin shell only (read-only, no business logic).
        // Supplies the pending-booking count badge in layouts/admin.
        // Only the aggregate count is shared so filtered lists never leak
        // booking references into pages with different filters applied.
        View::composer('layouts.admin', function ($view) {
            $view->with('adminPendingCount', Reservation::where('reservation_status', Reservation::STATUS_PENDING)->count());
        });
    }
}
