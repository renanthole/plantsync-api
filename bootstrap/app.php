<?php

use App\Exceptions\FaceNotEnrolledException;
use App\Exceptions\MissingRateException;
use App\Exceptions\MultipleFacesException;
use App\Exceptions\NoFaceDetectedException;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureSelfOrAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin'           => EnsureAdmin::class,
            'self_or_admin'   => EnsureSelfOrAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Not found.'], 404);
            }
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $e->validator->errors()->first() ?: 'Unprocessable Entity',
                    'errors'  => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (NoFaceDetectedException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        });

        $exceptions->render(function (MultipleFacesException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        });

        $exceptions->render(function (MissingRateException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors'  => ['rates' => array_map(fn ($band) => $band->value, $e->bands)],
                ], 422);
            }
        });

        $exceptions->render(function (FaceNotEnrolledException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => $e->getMessage()], 409);
            }
        });
    })->create();
