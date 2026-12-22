<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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
        $middleware->alias(['permission' => PermissionMiddleware::class]);

        // The permission check runs before route model binding, so a forbidden request never touches the database.
        $middleware->prependToPriorityList(SubstituteBindings::class, PermissionMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($wantsJson);

        // JSON errors share one shape: {success: false, message, errors}.
        $exceptions->render(function (ValidationException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errors()], $e->status);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                return response()->json(['success' => false, 'message' => $e->getMessage(), 'errors' => null], 401);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($wantsJson) {
            if ($wantsJson($request)) {
                $message = $e->getMessage() ?: Response::$statusTexts[$e->getStatusCode()];

                return response()->json(['success' => false, 'message' => $message, 'errors' => null], $e->getStatusCode());
            }
        });
    })->create();
