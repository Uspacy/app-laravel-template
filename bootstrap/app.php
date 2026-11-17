<?php

use App\Enums\Integration;
use App\Exceptions\JwtDecodeException;
use App\Http\Middleware\RequestLoggingMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Psr\Log\LogLevel;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        using: function (): void {
            foreach (Integration::cases() as $integration) {
                Route::middleware('api')
                    ->prefix("{$integration->value}/v1")
                    ->name("{$integration->slug()}.")
                    ->metadata(['integration' => $integration->value])
                    ->group(base_path("routes/{$integration->slug()}_v1.php"));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(RequestLoggingMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn () => true);
        $exceptions->level(JwtDecodeException::class, LogLevel::WARNING);

        $exceptions->render(function (JwtDecodeException $e) {
            return response()->json(
                ['message' => $e->getMessage()],
                Response::HTTP_UNAUTHORIZED,
            );
        });
    })->create();
