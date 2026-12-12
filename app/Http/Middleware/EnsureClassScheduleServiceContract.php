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

class EnsureClassScheduleServiceContract {

    public function handle(Request $request, Closure $next): Response {
        $queryId = $request->query('requestID');
        $headerId = $request->header('X-Request-ID');

        $requestId = is_string($headerId) && Str::isUuid($headerId) ? strtolower($headerId) : (is_string($queryId) && Str::isUuid($queryId) ? strtolower($queryId) : (string) Str::uuid());

        $request->attributes->set('schedule_request_id', $requestId);

        $expected = config('class_schedule_services.incoming_token');
        $supplied = $request->bearerToken();

        if (!is_string($expected) || strlen($expected) < 32) {
            return $this->reply(
                            $request,
                            503,
                            'Class Schedule service is not configured.'
                    );
        }

        if (!is_string($supplied) || !hash_equals($expected, $supplied)) {
            return $this->reply($request, 401, 'Unauthenticated.');
        }

        if ($queryId === null && $headerId === null) {
            return $this->reply(
                            $request,
                            422,
                            'A requestID or X-Request-ID is required.'
                    );
        }

        foreach ([$queryId, $headerId] as $id) {
            if ($id !== null && (!is_string($id) || !Str::isUuid($id))) {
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

            $body = $response instanceof JsonResponse ? $response->getData(true) : [];

            $body = is_array($body) ? $body : [];
            $httpStatus = $response->getStatusCode();

            $message = $httpStatus >= 500 ? 'Class Schedule service is unavailable.' : ($body['message'] ?? 'Request completed.');

            $extra = [];

            foreach (['errors', 'meta'] as $key) {
                if (isset($body[$key]) && is_array($body[$key])) {
                    $extra[$key] = $body[$key];
                }
            }

            return $this->reply(
                            $request,
                            $httpStatus,
                            $message,
                            $body['data'] ?? null,
                            $extra
                    );
        } catch (ValidationException $exception) {
            return $this->reply(
                            $request,
                            422,
                            'Invalid or missing request parameters.',
                            null,
                            ['errors' => $exception->errors()]
                    );
        } catch (HttpExceptionInterface $exception) {
            return $this->reply(
                            $request,
                            $exception->getStatusCode(),
                            'The request could not be completed.'
                    )->withHeaders($exception->getHeaders());
        } catch (Throwable $exception) {
            report($exception);

            return $this->reply(
                            $request,
                            500,
                            'Class Schedule service is unavailable.'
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
        $requestId = $request->attributes->get('schedule_request_id');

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
