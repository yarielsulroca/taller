<?php

use App\Domain\Errores\ExcepcionDeDominio;
use App\Http\Middleware\AuditarEscrituras;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            AuditarEscrituras::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport(ExcepcionDeDominio::class);

        $exceptions->render(function (ExcepcionDeDominio $e, Request $request) {
            $payload = [
                'code' => $e->codigo()->value,
                'message' => $e->getMessage(),
            ];

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json($payload, $e->status());
            }

            return Redirect::back()
                ->withErrors(['error' => $e->getMessage()])
                ->with('error', $payload);
        });
    })->create();
