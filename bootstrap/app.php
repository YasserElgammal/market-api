<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApi = function (\Illuminate\Http\Request $request) {
            return $request->is('api/*') || $request->is('auth/*') || $request->expectsJson();
        };

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'status' => false,
                    'message' => 'The requested resource was not found.',
                    'data' => null,
                ], 404);
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, \Illuminate\Http\Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'status' => false,
                    'message' => 'The HTTP method is not allowed for this route.',
                    'data' => null,
                ], 405);
            }
        });

        $exceptions->render(function (AuthenticationException $e, \Illuminate\Http\Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unauthenticated.',
                    'data' => null,
                ], 401);
            }
        });
    })->create();
