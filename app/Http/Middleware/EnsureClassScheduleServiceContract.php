<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureClassScheduleServiceContract {

    public function handle(
            Request $request,
            Closure $next
    ): Response {
        $expectedToken = config(
                'class_schedule_services.incoming_token'
        );

        /*
          |--------------------------------------------------------------------------
          | Check Service Configuration
          |--------------------------------------------------------------------------
         */

        if (
                !is_string($expectedToken) ||
                strlen($expectedToken) < 32
        ) {
            return response()->json([
                        'message' =>
                        'Class Schedule service is not configured.',
                            ], 503);
        }

        /*
          |--------------------------------------------------------------------------
          | Authenticate Consumer
          |--------------------------------------------------------------------------
         */

        $suppliedToken = $request->bearerToken();

        if (
                !is_string($suppliedToken) ||
                !hash_equals(
                        $expectedToken,
                        $suppliedToken
                )
        ) {
            return response()->json([
                        'message' => 'Unauthenticated.',
                            ], 401);
        }

        /*
          |--------------------------------------------------------------------------
          | Validate Request ID
          |--------------------------------------------------------------------------
         */

        $requestId = $request->header(
                'X-Request-ID'
        );

        if (
                !is_string($requestId) ||
                !Str::isUuid($requestId)
        ) {
            return response()->json([
                        'message' =>
                        'A valid X-Request-ID is required.',
                            ], 400);
        }

        /*
          |--------------------------------------------------------------------------
          | Continue Request
          |--------------------------------------------------------------------------
         */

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
