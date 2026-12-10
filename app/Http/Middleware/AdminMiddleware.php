<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware {

    /**
     * Only active administrator accounts may continue.
     */
    public function handle(Request $request, Closure $next): Response {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Access denied. Administrator access is required.');
        }

        return $next($request);
    }
}
