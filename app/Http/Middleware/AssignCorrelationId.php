<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignCorrelationId
{
    public function handle(Request $request, Closure $next): Response
    {
        $incoming = (string) $request->header('X-Correlation-ID');
        // Accept the caller's ID only if it is a UUID: arbitrary text could pollute the logs
        $id = Str::isUuid($incoming) ? $incoming : (string) Str::uuid();

        $request->attributes->set('correlation_id', $id);
        Log::withContext(['correlation_id' => $id]);       // every log line in this request carries it

        $response = $next($request);
        $response->headers->set('X-Correlation-ID', $id);

        return $response;
    }
}
