@extends('user-management.layout')
@section('title',$title)
@section('content')
    <div style="max-width:500px;margin:0 auto">
        @if($mode==='login')
            <h2>
                {{ auth()->check() ? 'Switch account' : 'Sign in' }}
            </h2>
            @auth
                <div class="warning">
                    You are currently signed in as
                    <strong>
                        {{ auth()->user()->name }}
                    </strong>
                    ({{ ucfirst(auth()->user()->role) }}).
    Enter another account's email and password to switch accounts.
                </div>
            @endauth
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <label for="email">
                    University email
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="username"
                    required
                    autofocus
                >
                <label for="password">
                    Password
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    maxlength="128"
                    required
                >
                <button type="submit">
                    {{ auth()->check() ? 'Switch account' : 'Sign in' }}
                </button>
            </form>
            @guest
                <p>
                    <a href="{{ route('password.request') }}">
                        Forgot password?
                    </a>
                </p>
            @endguest
            <p class="muted">
                Accounts are created by the administrator. There is no public registration.
            </p>
        @elseif($mode==='forgot')
            <h2>
                Request a password link
            </h2>
            <p>
                Enter your account email. Active accounts can receive a single-use password reset link valid for 15 minutes.
            </p>
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <label for="email">
                    Email
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    autofocus
                >
                <button type="submit">
                    Send password link
                </button>
            </form>
            <p>
                <a href="{{ route('login') }}">
                    Back to sign in
                </a>
            </p>
        @else
            <h2>
                Choose a password
            </h2>
            <p>
                Use 15 to 64 characters. Spaces and passphrases are allowed.
            </p>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="email">
                    Account email
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    autocomplete="email"
                >
                <label for="password">
                    New password
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    minlength="15"
                    maxlength="64"
                >
                <label for="password_confirmation">
                    Confirm password
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    minlength="15"
                    maxlength="64"
                >
                <button type="submit">
                    Save password
                </button>
            </form>
            <p>
                <a href="{{ route('password.request') }}">
                    Request a new link
                </a>
            </p>
        @endif
    </div>
@endsection
