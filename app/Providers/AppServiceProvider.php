<?php

namespace App\Providers;

use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('components.paginasi');

        View::composer('components.page-header', function ($view) {
            $view->with('jumlahTerlambat', auth()->check() ? Peminjaman::terlambat()->count() : 0);
        });
    }
}
