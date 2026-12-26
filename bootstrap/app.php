<?php

use App\Http\Middleware\EnsureAccountCanUseToken;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('api')->prefix('api/admin')->group(__DIR__.'/../routes/admin.php');
            Route::middleware('api')->prefix('api/user')->group(__DIR__.'/../routes/user.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // There is no login page to send a guest to: without this, a request without an Accept header would fail with a 500.
        $middleware->redirectGuestsTo(fn () => null);

        $middleware->alias(['permission' => PermissionMiddleware::class, 'account' => EnsureAccountCanUseToken::class]);

        // A deactivated account, or a token issued before its sessions were ended, is refused right after auth.
        $middleware->appendToPriorityList(Authenticate::class, EnsureAccountCanUseToken::class);

        // The permission check runs before route model binding, so a forbidden request never touches the database.
        $middleware->prependToPriorityList(SubstituteBindings::class, PermissionMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The API answers its errors as JSON, in Laravel's own shape, whatever the Accept header says.
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
    })->create();
