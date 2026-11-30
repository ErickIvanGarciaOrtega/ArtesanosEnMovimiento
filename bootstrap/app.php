<?php

use App\Http\Middleware\EnsureUserRole;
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
    ->withMiddleware(function (Middleware $middleware) {
        // S05 FIX: Acepta localhost y cualquier dominio válido conectado en Hostinger
        // sin requerir modificar código cuando el colectivo reclame su dominio definitivo.
        $middleware->trustHosts(at: [
            'localhost',
            '127.0.0.1',
            '^([a-z0-9-]+\.)+[a-z]{2,}$',
        ]);

        // Detecta correctamente HTTPS detrás del proxy LiteSpeed de Hostinger
        $middleware->trustProxies(at: '*');

        $middleware->alias(['role' => EnsureUserRole::class]);

        $middleware->redirectUsersTo(function (Request $request) {
            return route($request->user('web')?->role === 'emprendedor'
                ? 'emprendedor.dashboard'
                : 'admin.dashboard');
        });

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('emprendedor/*') || $request->is('emprendedor')) {
                return route('emprendedor.login');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();