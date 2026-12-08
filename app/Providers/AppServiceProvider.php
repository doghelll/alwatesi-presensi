<?php

namespace App\Providers;

use App\Models\Guru;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        View::composer('components.navbar', function (ViewContract $view): void {
            $user = auth()->user();
            $isWaliKelas = $user instanceof Guru && $user->isWaliKelas();

            $view->with('isWaliKelas', $isWaliKelas);
        });
    }
}
