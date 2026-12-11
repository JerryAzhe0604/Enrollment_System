@extends('user-management.layout')
@section('title','My profile')
@section('content')
    <div class="card">
        <h2>
            My profile
        </h2>
        <p class="muted">
            Role, university ID, student year, semester, account status and eligibility are managed by the administrator.
        </p>
        <dl>
            <dt>
                University ID
            </dt>
            <dd>
                {{ $user->university_id ?? '—' }}
            </dd>
            <dt>
                Role
            </dt>
            <dd>
                {{ ucwords(str_replace('_',' ',$user->role)) }}
            </dd>
            <dt>
                Status
            </dt>
            <dd>
                {{ ucfirst($user->account_status) }}
            </dd>
        </dl>
        @if($user->role==='student')
            <dl>
                <dt>
                    Year of study
                </dt>
                <dd>
                    {{ $user->student_year ? 'Year '.$user->student_year : 'Not assigned' }}
                </dd>
                <dt>
                    Semester
                </dt>
                <dd>
                    {{ $user->student_semester ? 'Semester '.$user->student_semester : 'Not assigned' }}
                </dd>
            </dl>
            <p>
                Enrollment eligibility:
                <strong>
                    {{ $user->enrollment_eligible?'Eligible':'Restricted' }}
                </strong>
            </p>
            @if(!$user->enrollment_eligible)
                <p>
                    {{ $user->eligibility_reason }}
                </p>
            @endif
        @endif
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PATCH')
            <div class="field">
                <label for="name">
                    Name
                </label>
                <input
                    id="name"
                    name="name"
                    value="{{ old('name',$user->name) }}"
                    maxlength="100"
                    required
                >
            </div>
            <div class="field">
                <label for="email">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email',$user->email) }}"
                    maxlength="255"
                    required
                >
            </div>
            <div class="field">
                <label for="phone">
                    Phone
                </label>
                <input
                    id="phone"
                    name="phone"
                    value="{{ old('phone',$user->phone) }}"
                    maxlength="30"
                >
            </div>
            <div class="field">
                <label for="email_current_password">
                    Current password, if changing email
                </label>
                <input
                    id="email_current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                >
                <small class="muted">
                    Changing your login email requires your current password.
                </small>
            </div>
            <button>
                Save profile
            </button>
        </form>
    </div>
    <div class="card">
        <h2>
            Change password
        </h2>
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="current_password">
                    Current password
                </label>
                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
            </div>
            <div class="field">
                <label for="password">
                    New password
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    minlength="15"
                    maxlength="64"
                    autocomplete="new-password"
                    required
                >
                <small class="muted">
                    Use 15 to 64 characters. Spaces and passphrases are allowed.
                </small>
            </div>
            <div class="field">
                <label for="password_confirmation">
                    Confirm new password
                </label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    minlength="15"
                    maxlength="64"
                    autocomplete="new-password"
                    required
                >
            </div>
            <button>
                Change password
            </button>
        </form>
    </div>
@endsection
