<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class EnsureCourseServiceContract {

    public function handle(Request $request, Closure $next): Response {
        $queryId = $request->query('requestID');
        $headerId = $request->header('X-Request-ID');

        $requestId = is_string($queryId) && Str::isUuid($queryId) ? strtolower($queryId) : (
                is_string($headerId) && Str::isUuid($headerId) ? strtolower($headerId) : (string) Str::uuid()
        );

        $request->attributes->set('course_request_id', $requestId);

        $expected = config('course_services.incoming_token');
        $supplied = $request->bearerToken();

        if (!is_string($expected) || strlen($expected) < 32) {
            return $this->failure(
                            $request,
                            503,
                            'Course service is not configured.'
                    );
        }

        if (
                !is_string($supplied) || !hash_equals($expected, $supplied)
        ) {
            return $this->failure(
                            $request,
                            401,
                            'Unauthenticated.'
                    );
        }

        if ($queryId === null && $headerId === null) {
            return $this->failure(
                            $request,
                            422,
                            'A requestID or X-Request-ID is required.'
                    );
        }

        foreach ([$queryId, $headerId] as $id) {
            if (
                    $id !== null && (!is_string($id) || !Str::isUuid($id))
            ) {
                return $this->failure(
                                $request,
                                422,
                                'The request ID must be a UUID.'
                        );
            }
        }

        if (
                $queryId !== null && $headerId !== null && strtolower($queryId) !== strtolower($headerId)
        ) {
            return $this->failure(
                            $request,
                            422,
                            'The request IDs must match.'
                    );
        }

        try {
            return $next($request)->withHeaders([
                        'X-Request-ID' => $requestId,
                        'Cache-Control' => 'no-store',
                        'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (ValidationException $exception) {
            return $this->failure(
                            $request,
                            422,
                            'Invalid or missing request parameters.',
                            $exception->errors()
                    );
        } catch (HttpExceptionInterface $exception) {
            return $this->failure(
                            $request,
                            $exception->getStatusCode(),
                            $exception->getStatusCode() === 429 ? 'Too many requests. Try again later.' : 'The request could not be completed.'
                    )->withHeaders($exception->getHeaders());
        } catch (Throwable $exception) {
            report($exception);

            return $this->failure(
                            $request,
                            500,
                            'Course service is unavailable.'
                    );
        }
    }

    private function failure(
            Request $request,
            int $httpStatus,
            string $message,
            array $errors = []
    ): JsonResponse {
        $requestId = $request->attributes->get('course_request_id');

        $body = [
            'requestID' => $requestId,
            'status' => $httpStatus >= 500 ? 'E' : 'F',
            'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
            'message' => $message,
            'data' => null,
        ];

        if ($errors) {
            $body['errors'] = $errors;
        }

        return response()->json(
                        $body,
                        $httpStatus
                )->withHeaders([
                    'X-Request-ID' => $requestId,
                    'Cache-Control' => 'no-store',
                    'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
