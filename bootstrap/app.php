<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Exceptions\RegistrationRejected;
use App\Http\Middleware\AssignCorrelationId;
use App\Http\Middleware\SecurityHeaders;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        // Global and first, so 401/404 errors, web requests and log lines all carry the ID
        $middleware->prepend(AssignCorrelationId::class);
        $middleware->prepend(SecurityHeaders::class);      // global, so error pages get the headers too

        // Production only (Laravel skips it for local and tests): reject any Host other than APP_URL's
        $middleware->trustHosts(
            at: fn () => ['^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST)).'$'],
            subdomains: false,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A full event is a normal outcome: RegistrationService logs it as one line, not a stack trace
        $exceptions->dontReport(RegistrationRejected::class);

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiExceptionRenderer::render($e, $request);
            }
        });
    })->create();
