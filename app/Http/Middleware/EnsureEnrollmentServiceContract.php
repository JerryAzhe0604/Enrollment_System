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

class EnsureEnrollmentServiceContract {

    public function handle(Request $request, Closure $next): Response {
        $queryId = $request->query('requestID');
        $headerId = $request->header('X-Request-ID');

        $correlationId = is_string($queryId) && Str::isUuid($queryId) ? strtolower($queryId) : (
                is_string($headerId) && Str::isUuid($headerId) ? strtolower($headerId) : (string) Str::uuid()
        );

        $request->attributes->set(
                'enrollment_request_id',
                $correlationId
        );

        $expected = config('enrollment_services.incoming_token');
        $supplied = $request->bearerToken();

        if (!is_string($expected) || strlen($expected) < 32) {
            return $this->reply(
                            $request,
                            503,
                            'Enrollment service is not configured.'
                    );
        }

        if (
                !is_string($supplied) || !hash_equals($expected, $supplied)
        ) {
            return $this->reply(
                            $request,
                            401,
                            'Unauthenticated.'
                    );
        }

        if ($queryId === null && $headerId === null) {
            return $this->reply(
                            $request,
                            422,
                            'A valid requestID or X-Request-ID is required.'
                    );
        }

        foreach ([$queryId, $headerId] as $id) {
            if (
                    $id !== null && (!is_string($id) || !Str::isUuid($id))
            ) {
                return $this->reply(
                                $request,
                                422,
                                'The request ID must be a UUID.'
                        );
            }
        }

        if (
                $queryId !== null && $headerId !== null && strtolower($queryId) !== strtolower($headerId)
        ) {
            return $this->reply(
                            $request,
                            422,
                            'The request IDs must match.'
                    );
        }

        try {
            $response = $next($request);

            if (!$response instanceof JsonResponse) {
                return $this->reply(
                                $request,
                                500,
                                'Invalid service response.'
                        );
            }

            $body = $response->getData(true);
            $body = is_array($body) ? $body : [];

            return $this->reply(
                            $request,
                            $response->getStatusCode(),
                            $body['message'] ?? 'Request completed.',
                            $body['data'] ?? null,
                            isset($body['meta']) ? ['meta' => $body['meta']] : []
                    );
        } catch (ValidationException $exception) {
            return $this->reply(
                            $request,
                            422,
                            'The request contains invalid or missing fields.',
                            null,
                            ['errors' => $exception->errors()]
                    );
        } catch (HttpExceptionInterface $exception) {
            return $this->reply(
                            $request,
                            $exception->getStatusCode(),
                            $exception->getStatusCode() === 429 ? 'Too many requests. Try again later.' : 'The request could not be completed.'
                    )->withHeaders($exception->getHeaders());
        } catch (Throwable $exception) {
            report($exception);

            return $this->reply(
                            $request,
                            500,
                            'Enrollment service is unavailable.'
                    );
        }
    }

    private function reply(
            Request $request,
            int $httpStatus,
            string $message,
            ?array $data = null,
            array $extra = []
    ): JsonResponse {
        $requestId = $request->attributes->get(
                'enrollment_request_id'
        );

        $status = $httpStatus >= 500 ? 'E' : ($httpStatus >= 400 ? 'F' : 'S');

        return response()->json(
                        array_merge([
                    'requestID' => $requestId,
                    'status' => $status,
                    'timeStamp' => now('UTC')->format('Y-m-d H:i:s'),
                    'message' => $message,
                    'data' => $status === 'S' ? $data : null,
                                ], $extra),
                        $httpStatus
                )->withHeaders([
                    'X-Request-ID' => $requestId,
                    'Cache-Control' => 'no-store',
                    'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
