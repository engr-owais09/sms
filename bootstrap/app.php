<?php

use App\Core\Localization\Middleware\SetLocaleAndDirection;
use App\Core\Tenancy\Middleware\IdentifyTenantBySubdomain;
use App\Http\Middleware\EnforceIdleSessionTimeout;
use App\Http\Middleware\EnforcePasswordChangeMiddleware;
use App\Http\Middleware\RequestContextMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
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
        $trustedProxies = env('TRUSTED_PROXIES');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $middleware->trustProxies(
                at: trim($trustedProxies) === '*'
                    ? '*'
                    : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))))
            );
        }

        $middleware->validateCsrfTokens(except: [
            'webhooks/payments/*',
        ]);

        $middleware->web(append: [
            IdentifyTenantBySubdomain::class,
            RequestContextMiddleware::class,
            SetLocaleAndDirection::class,
            EnforceIdleSessionTimeout::class,
            EnforcePasswordChangeMiddleware::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'tenant' => \App\Core\Tenancy\Middleware\RequireTenantWorkspace::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            \App\Core\Tenancy\Middleware\RequireTenantWorkspace::class,
        );
        $middleware->prependToPriorityList(
            \App\Core\Tenancy\Middleware\RequireTenantWorkspace::class,
            \App\Core\Tenancy\Middleware\IdentifyTenantBySubdomain::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
