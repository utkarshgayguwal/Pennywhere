<?php

use App\Exceptions\ApiExceptionResponder;
use App\Exceptions\ConflictException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(ConflictException::class);

        // Laravel's own message includes the values being saved, which can be bank descriptions.
        $exceptions->report(function (QueryException $exception): void {
            Log::error('Database query failed.', [
                'sql' => $exception->getSql(),
                'code' => $exception->getCode(),
                'at' => collect($exception->getTrace())
                    ->filter(fn (array $frame) => str_starts_with($frame['file'] ?? '', app_path()))
                    ->map(fn (array $frame) => $frame['file'].':'.$frame['line'])
                    ->first(),
            ]);
        })->stop();

        $exceptions->render(fn (Throwable $exception, Request $request) => $request->is('api/*')
            ? (new ApiExceptionResponder)($exception)
            : null);
    })->create();
