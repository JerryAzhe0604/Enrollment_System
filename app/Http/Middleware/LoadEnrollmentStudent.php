<?php

namespace App\Http\Middleware;

use App\Services\Enrollment\EnrollmentStudentClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoadEnrollmentStudent {

    public function __construct(
            private EnrollmentStudentClient $students
    ) {
        
    }

    public function handle(
            Request $request,
            Closure $next
    ): Response {
        $this->students->current();

        $response = $next($request);

        $response->headers->set(
                'Cache-Control',
                'no-store, private'
        );

        return $response;
    }
}
