<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;



return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->alias([
            'JsonRes' => \App\Http\Middleware\JsonRes::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'menu' => \App\Http\Middleware\AdminMenuPermission::class,
            'admin.permissions' => \App\Http\Middleware\ManageAdminPermissions::class,
            'student.not_suspended' => \App\Http\Middleware\EnsureStudentNotSuspended::class,

        ]);

        // Maintenance bypass cookie (Server Tools) is read raw before the web middleware runs
        $middleware->encryptCookies(except: ['laravel_maintenance']);

        // Smaller API responses: compact JSON + gzip when the app accepts it
        $middleware->api(append: [
            \App\Http\Middleware\CompactJsonResponse::class,
        ]);


    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.'
                ], 401);
            }
        });
    })

    ->create();