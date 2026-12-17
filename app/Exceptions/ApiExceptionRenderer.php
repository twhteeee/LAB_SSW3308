<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): JsonResponse
    {
        [$status, $code, $message, $errors] = match (true) {
            $e instanceof ValidationException => [422, 'validation_failed', 'The given data was invalid.', $e->errors()],
            $e instanceof AuthenticationException => [401, 'unauthenticated', 'Authentication is required.', null],
            $e instanceof RegistrationRejected => [$e->status, $e->reason, $e->getMessage(), null],
            $e instanceof HttpExceptionInterface => self::fromHttp($e),
            default => [500, 'server_error', 'Something went wrong on our side.', null],
        };

        $id = $request->attributes->get('correlation_id') ?? (string) Str::uuid();

        $body = ['message' => $message, 'code' => $code, 'correlation_id' => $id];
        if ($errors) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status)->header('X-Correlation-ID', $id);
    }

    private static function fromHttp(HttpExceptionInterface $e): array
    {
        return match ($e->getStatusCode()) {
            403 => [403, 'forbidden', 'You are not allowed to do this.', null],
            404 => [404, 'not_found', 'Resource not found.', null],       // hides model names
            405 => [405, 'method_not_allowed', 'Method not allowed.', null],
            419 => [419, 'session_expired', 'Session expired. Reload and try again.', null],
            429 => [429, 'too_many_requests', 'Too many requests.', null],
            default => [$e->getStatusCode(), 'http_error', 'The request could not be completed.', null],
        };
    }
}
