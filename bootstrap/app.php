<?php

use App\Http\Middleware\MarkHttpActivity;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(MarkHttpActivity::class);

        $middleware->throttleApi();

        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            // reason expiry dititipkan lewat request attributes karena callback Sanctum gak nerima $request
            $reason = $request->attributes->get('token_expired_reason');

            if ($reason) {
                return response()->json(['message' => 'Unauthenticated.', 'reason' => $reason], 401);
            }
        });

        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $wantsJsonEnvelope = $request->is('api/*') || $request->expectsJson();

            if (! $wantsJsonEnvelope
                || ! $response instanceof JsonResponse
                || $response->getStatusCode() < 400) {
                return $response;
            }

            $data = $response->getData(true);

            if (! is_array($data) || array_key_exists('success', $data)) {
                return $response;
            }

            return $response->setData(['success' => false, ...$data]);
        });
    })->create();
