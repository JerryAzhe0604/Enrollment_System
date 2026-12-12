<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictStudentPages {

    public function handle(Request $request, Closure $next): Response {

        if ($request->user()?->role !== 'student') {
            return $next($request);
        }


        if (
                $request->routeIs('dashboard', 'login') || $request->path() === '/'
        ) {
            $request->session()->forget('url.intended');

            return redirect()->route('enrollment.index');
        }


        abort_unless(
                $request->routeIs(
                        'enrollment.*',
                        'profile.*',
                        'account.home',
                        'logout'
                ),
                403,
                'Students can access only enrollment and their own profile.'
        );

        return $next($request);
    }
}
