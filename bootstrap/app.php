<?php

use App\Http\Middleware\AuthenticateWithApiKey;
use App\Http\Middleware\BlockDuringImpersonation;
use App\Http\Middleware\CheckImpersonationExpiry;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\CheckWithinLimit;
use App\Http\Middleware\EnforceTenantStatus;
use App\Http\Middleware\RequireFeature;
use App\Http\Middleware\RequireSuperAdmin;
use App\Http\Middleware\RequireTenantUser;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust Render's load balancer so request()->secure() works behind HTTPS termination
        $middleware->trustProxies(at: '*');

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            ResolveTenant::class,
            EnforceTenantStatus::class,
            CheckImpersonationExpiry::class,
            BlockDuringImpersonation::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'api.key'     => AuthenticateWithApiKey::class,
            'feature'     => RequireFeature::class,
            'limit'       => CheckWithinLimit::class,
            'super-admin' => RequireSuperAdmin::class,
            'tenant-user' => RequireTenantUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
