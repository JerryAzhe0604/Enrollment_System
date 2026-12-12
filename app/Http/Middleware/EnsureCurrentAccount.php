<?php

namespace App\Http\Middleware;

use App\Services\UserManagement;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentAccount {

    public function __construct(private UserManagement $module) {
        
    }

    public function handle(Request $request, Closure $next): Response {
        $response = $this->module->ensureCurrentSession($request, $next);
        if ($request->routeIs(
                        'login',
                        'login.store',
                        'logout',
                        'account.home',
                        'password.*',
                        'profile.*',
                        'users.*',
                        'history.*',
                )) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
        }
        return $response;
    }
}
