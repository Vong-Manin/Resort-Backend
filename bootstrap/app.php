<?php

/**
 * bootstrap/app.php
 * --------------------------------------------------------------------------
 * Application bootstrap configuration for Sea Breeze Resort API.
 * - Registers API & Web routes
 * - Registers custom 'role' middleware alias (CheckRole) for route-level RBAC
 * - Forces JSON exception responses for all /api/* endpoints
 * --------------------------------------------------------------------------
 */

use App\Http\Middleware\CheckRole;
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
        // Register route middleware alias for role-based access control
        $middleware->alias([
            'role' => CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always return JSON for API requests instead of HTML redirects
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
