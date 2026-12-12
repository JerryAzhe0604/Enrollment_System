<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Str;

class EnsureClassServiceContract {

    public function handle(Request $request, Closure $next): Response {
        $expectedToken = config(
                'class_management_services.incoming_token'
        );

        if (
                !is_string($expectedToken) ||
                strlen($expectedToken) < 32
        ) {
            return response()->json([
                        'message' => 'Class service is not configured.',
                            ], 503);
        }

        $suppliedToken = $request->bearerToken();

        if (
                !is_string($suppliedToken) ||
                !hash_equals($expectedToken, $suppliedToken)
        ) {
            return response()->json([
                        'message' => 'Unauthenticated.',
                            ], 401);
        }

        $requestId = $request->header('X-Request-ID');

        if (
                !is_string($requestId) ||
                !Str::isUuid($requestId)
        ) {
            return response()->json([
                        'message' => 'A valid X-Request-ID is required.',
                            ], 400);
        }

        $response = $next($request);

        $response->headers->set(
                'X-Request-ID',
                $requestId
        );

        $response->headers->set(
                'Cache-Control',
                'no-store'
        );

        $response->headers->set(
                'X-Content-Type-Options',
                'nosniff'
        );

        return $response;
    }
}
