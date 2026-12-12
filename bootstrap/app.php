<?php

use App\Http\Middleware\EnsureCurrentAccount;
use App\Http\Middleware\EnsureUserServiceContract;
use App\Http\Middleware\AdminMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\EnsureClassServiceContract;
use App\Http\Middleware\EnsureClassScheduleServiceContract;

return Application::configure(basePath: dirname(__DIR__))->withRouting(
                web: __DIR__ . '/../routes/web.php',
                api: __DIR__ . '/../routes/api.php',
                commands: __DIR__ . '/../routes/console.php',
                health: '/up',
        )->withMiddleware(function (Middleware $middleware): void {
            $middleware->prepend(EnsureUserServiceContract::class);
            $middleware->web(append: [EnsureCurrentAccount::class]);
            $middleware->redirectGuestsTo(fn(Request $request) => route('login'));
            $middleware->redirectUsersTo(fn(Request $request) => route('account.home'));
            $middleware->alias([
                'admin' => AdminMiddleware::class,
                'prevent-back-history' => PreventBackHistory::class,
                'class-service' => EnsureClassServiceContract::class,
                'class-schedule-service' =>
                EnsureClassScheduleServiceContract::class,
            ]);
        })->withExceptions(function (Exceptions $exceptions): void {
            $exceptions->shouldRenderJsonWhen(fn(Request $request) => $request->is('api/*') || $request->expectsJson());
        })->create();
