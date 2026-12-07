<?php

use App\Http\Middleware\EnsureUserRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up'
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\PrivateWebResponse::class, \App\Http\Middleware\ApplyBusinessSettings::class]);
        $middleware->alias([
            'role' => EnsureUserRole::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (\Illuminate\Http\Request $request) => $request->is('admin', 'admin/*') ? route('admin.masuk') : route('login')
        );

        $middleware->validateCsrfTokens(except: [
            'payment/midtrans/notification',
            'webhooks/resend',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['account','holder','bank']);
        $exceptions->respond(fn (\Symfony\Component\HttpFoundation\Response $response) =>
            \App\Http\Middleware\PrivateWebResponse::protect($response));
    })
    ->create();