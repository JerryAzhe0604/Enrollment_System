<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserServiceContract {

    public function handle(Request $request, Closure $next): Response {
        if (!$request->is('api/users', 'api/users/*')) {
            return $next($request);
        }
        $provided = $request->query('requestID');
        $requestID = is_string($provided) && Str::isUuid($provided) ? strtolower($provided) : (string) Str::uuid();
        $request->attributes->set('user_service_request_id', $requestID);
        $response = $next($request);
        $httpStatus = $response->getStatusCode();
        $status = $httpStatus >= 200 && $httpStatus < 300 ? 'S' : ($httpStatus >= 500 ? 'E' : 'F');
        $payload = $response instanceof JsonResponse ? $response->getData(true) : [];
        $payload = is_array($payload) ? $payload : [];
        $message = match (true) {
            $status === 'S' => 'Request completed successfully.',
            $httpStatus === 401 => 'Unauthenticated.',
            $httpStatus === 403 => 'You are not allowed to access this resource.',
            $httpStatus === 404 => 'The requested user resource was not found.',
            $httpStatus === 405 => 'This HTTP method is not allowed.',
            $httpStatus === 422 => 'The request contains invalid or missing fields.',
            $httpStatus === 429 => 'Too many requests. Try again later.',
            $httpStatus >= 500 => 'The user service is unavailable.',
            default => 'The request could not be completed.',
        };
        $body = [
            'requestID' => $requestID,
            'status' => $status,
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'message' => $message,
            'data' => $status === 'S' ? $payload['data'] ?? null : null,
        ];
        if ($status === 'S' && isset($payload['meta']) && is_array($payload['meta'])) {
            $body['meta'] = $payload['meta'];
        }
        if ($httpStatus === 422 && isset($payload['errors']) && is_array($payload['errors'])) {
            $body['errors'] = $payload['errors'];
        }
        if ($response instanceof JsonResponse) {
            $response->setData($body);
        } else {
            $headers = $response->headers->all();
            unset($headers['content-type'], $headers['content-length'], $headers['etag']);
            $response = response()->json(
                    $body,
                    $httpStatus,
                    $headers,
            );
        }
        $response->headers->remove('Content-Length');
        $response->headers->remove('ETag');
        $response->headers->set('X-Request-ID', $requestID);
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        Log::info('User service request completed', [
            'requestID' => $requestID,
            'status' => $status,
            'http_status' => $httpStatus,
            'path' => $request->path(),
        ]);
        return $response;
    }
}
