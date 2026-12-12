<?php

namespace App\Observers;

use App\Services\UserManagement;
use App\Models\User;
use SplObserver;
use SplSubject;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

class AccountAccessObserver implements SplObserver {

    private const ADMIN = [
        'accountForm',
        'accounts',
        'accountDetails',
        'history',
        'createAccount',
        'updateAccount',
        'changeAccountStatus',
        'linkedRecordsFor',
    ];
    private const SELF = [
        'currentProfile',
        'updateProfile',
        'changeOwnPassword',
        'logout',
    ];

    public function update(SplSubject $subject): void {
        if (!$subject instanceof UserManagement) {
            throw new \InvalidArgumentException('Unsupported subject.');
        }
        $event = $subject->event();
        if (($event['phase'] ?? null) !== 'authorize') {
            return;
        }
        $action = $event['action'];
        if ($action === 'ensureCurrentSession') {
            $request = $event['request'];
            $authenticated = $request->user();
            if (!$authenticated) {
                return;
            }
            $user = $authenticated->fresh();
            if (!$user || $user->account_status !== 'active' || (int) $request->session()->get('auth_version', -1) !== (int) $user->auth_version) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                throw new HttpResponseException($request->expectsJson() ? response()->json(['message' => 'Please sign in again.'], 401) : redirect()->route('login')->withErrors(['email' => 'Your account changed or is inactive. Please sign in again or contact the administrator.']));
            }
            Auth::guard('web')->setUser($user);
            return;
        }
        if ($action === 'authorizeServiceRequest') {
            $expected = config('user_management_services.incoming_token');
            if (!is_string($expected) || strlen($expected) < 32) {
                throw new HttpResponseException(response()->json(['message' => 'User service is not configured.'], 503));
            }
            $supplied = $event['request']->bearerToken();
            if (!is_string($supplied) || !hash_equals($expected, $supplied)) {
                throw new HttpResponseException(response()->json(['message' => 'Unauthenticated.'], 401));
            }
            $subject->updateEvent(['service_authorized' => true]);
            return;
        }
        if (in_array(
                        $action,
                        [
                            'lecturerDirectory',
                            'userForService',
                        ],
                        true,
                )) {
            if (!$event['service_authorized']) {
                throw new HttpResponseException(response()->json(['message' => 'Unauthenticated.'], 401));
            }
            return;
        }
        if (in_array(
                        $action,
                        [
                            'login',
                            'sendPasswordReset',
                            'resetPassword',
                        ],
                        true,
                )) {
            return;
        }
        $actor = $event['actor'] instanceof User ? $event['actor']->fresh() : null;
        abort_unless($actor && $actor->account_status === 'active' && in_array(
                        $actor->role,
                        User::ROLES,
                        true,
                ), 403);
        $subject->updateEvent(['actor' => $actor]);
        if (in_array(
                        $action,
                        self::ADMIN,
                        true,
                )) {
            abort_unless($actor->isAdmin(), 403);
            return;
        }
        if (in_array(
                        $action,
                        self::SELF,
                        true,
                )) {
            return;
        }
        abort(403, 'Unsupported module operation.');
    }
}
