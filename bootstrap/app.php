<?php

use App\Http\Middleware\HarusGantiPassword;
use App\Http\Middleware\IsDutyTeacher;
use App\Http\Middleware\IsTeacher;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'is.teacher' => IsTeacher::class,
            'is.duty.teacher' => IsDutyTeacher::class,
            'harus.ganti.password' => HarusGantiPassword::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if (! $request->expectsJson()) {
                session()->flash('error', 'Anda telah keluar atau sesi telah berakhir. Silakan login kembali.');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
