<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'no-cache' => \App\Http\Middleware\NoCacheHeaders::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'save-once' => \App\Http\Middleware\SaveOnce::class,
            'user-status' => \App\Http\Middleware\CheckUserStatus::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 23503 = foreign key violation: the record is still used elsewhere.
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($e->getCode() === '23503' && ! $request->is('api/*')) {
                return back()->withErrors([
                    'in_use' => 'This cannot be deleted or changed because existing orders or logs still use it.',
                ]);
            }
        });
    })->create();
