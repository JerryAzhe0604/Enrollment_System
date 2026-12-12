<?php

namespace App\Http\Controllers;

use App\Services\UserManagement;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller {

    public function __construct(private UserManagement $module) {
        
    }

    public function loginForm() {
        return view('user-management.auth', [
            'mode' => 'login',
            'title' => 'Login',
        ]);
    }

    public function login(Request $request) {
        $this->module->login($request);

        if ($request->user()->role === 'student') {
            $request->session()->forget('url.intended');

            return redirect()->route('enrollment.index');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request) {
        $this->module->logout($request);

        return redirect()->route('login');
    }

    public function forgotForm() {
        return view('user-management.auth', [
            'mode' => 'forgot',
            'title' => 'Forgot password',
        ]);
    }

    public function sendReset(Request $request) {
        $this->module->sendPasswordReset($request);

        return back()->with(
                        'status',
                        'If an active account matches that email, a password reset link will be sent.'
                );
    }

    public function resetForm(Request $request, string $token) {
        return view('user-management.auth', [
            'mode' => 'reset',
            'title' => 'Reset password',
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request) {
        $this->module->resetPassword($request);

        return redirect()
                        ->route('login')
                        ->with(
                                'status',
                                'Password saved. Sign in with your new password.'
                        );
    }

    public function profile(Request $request) {
        return view('user-management.profile', [
            'user' => $this->module->currentProfile($request->user()),
        ]);
    }

    public function updateProfile(Request $request) {
        $this->module->updateProfile($request);

        return back()->with('status', 'Profile updated.');
    }

    public function changePassword(Request $request) {
        $this->module->changeOwnPassword($request);

        return back()->with(
                        'status',
                        'Password changed. Other sessions must sign in again.'
                );
    }

    public function index(Request $request) {
        return view('user-management.users', [
            'mode' => 'index',
            'title' => 'Manage users',
            'users' => $this->module->accounts(
                    $request->user(),
                    $request->all()
            ),
        ]);
    }

    public function create(Request $request) {
        return view('user-management.users', [
            'mode' => 'form',
            'title' => 'Create account',
            'user' => $this->module->accountForm(
                    $request->user()
            ),
            'editing' => false,
        ]);
    }

    public function store(Request $request) {
        $user = $this->module->createAccount(
                $request->user(),
                $request->all()
        );

        return redirect()
                        ->route('users.show', $user)
                        ->with(
                                'status',
                                'Account created. The user can sign in with the assigned password.'
                        );
    }

    public function show(Request $request, User $user) {
        return view('user-management.users', [
            'mode' => 'show',
            'title' => 'Account details',
                ] + $this->module->accountDetails(
                        $request->user(),
                        $user
                ));
    }

    public function edit(Request $request, User $user) {
        return view('user-management.users', [
            'mode' => 'form',
            'title' => 'Edit account',
            'user' => $this->module->accountForm(
                    $request->user(),
                    $user
            ),
            'editing' => true,
        ]);
    }

    public function update(Request $request, User $user) {
        $updated = $this->module->updateAccount(
                $request->user(),
                $user,
                $request->all(),
        );

        if ($request->user()->id === $updated->id) {
            $request->session()->put(
                    'auth_version',
                    $updated->auth_version
            );
        }

        return redirect()
                        ->route('users.show', $updated)
                        ->with(
                                'status',
                                'Account updated. Change history was recorded.'
                        );
    }

    public function changeStatus(Request $request, User $user) {
        $request->validate([
            'account_status' => [
                'required',
                \Illuminate\Validation\Rule::in(User::STATUSES),
            ],
            'change_reason' => [
                'required',
                'string',
                'max:500',
            ],
        ]);

        $updated = $this->module->changeAccountStatus(
                $request->user(),
                $user,
                $request->input('account_status'),
                $request->input('change_reason'),
        );

        return redirect()
                        ->route('users.show', $updated)
                        ->with(
                                'status',
                                'Status changed. Linked records were preserved.'
                        );
    }

    public function history(Request $request) {
        return view('user-management.history', [
            'logs' => $this->module->history(
                    $request->user(),
                    $request->all()
            ),
        ]);
    }
}
