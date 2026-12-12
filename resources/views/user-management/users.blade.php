@extends('user-management.layout')
@section('title',$title)
@section('content')
    @if($mode==='index')
        <div class="card">
            <h2>
                User accounts
            </h2>
            <p class="muted">
                Search profiles, manage roles, and maintain account access.
            </p>
            <a class="btn" href="{{ route('users.create') }}">
                Create account
            </a>
            <form method="GET" action="{{ route('users.index') }}" class="filter-form">
                <div>
                    <label for="search">
                        Name, email or university ID
                    </label>
                    <input
                        id="search"
                        name="search"
                        value="{{ request('search') }}"
                        maxlength="100"
                    >
                </div>
                <div>
                    <label for="role">
                        Role
                    </label>
                    <select id="role" name="role">
                        <option value="">
                            All roles
                        </option>
                        @foreach(\App\Models\User::ROLES as $role)
                            <option value="{{ $role }}" @selected(request('role') === $role)>
                                {{ ucwords(str_replace('_',' ',$role)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status">
                        Status
                    </label>
                    <select id="status" name="status">
                        <option value="">
                            All statuses
                        </option>
                        @foreach(\App\Models\User::STATUSES as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit">Filter</button>
                    <a href="{{ route('users.index') }}">Clear</a>
                </div>
            </form>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>
                                Name
                            </th>
                            <th>
                                University ID
                            </th>
                            <th>
                                Email
                            </th>
                            <th>
                                Role
                            </th>
                            <th>
                                Status
                            </th>
                            <th>
                                Action
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td>
                                    {{ $user->name }}
                                </td>
                                <td>
                                    {{ $user->university_id ?? '—' }}
                                </td>
                                <td>
                                    {{ $user->email }}
                                </td>
                                <td>
                                    {{ ucwords(str_replace('_',' ',$user->role)) }}
                                </td>
                                <td>
                                    <span class="badge {{ $user->account_status }}">
                                        {{ ucfirst($user->account_status) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('users.show', $user) }}">
                                        Details
                                    </a>
                                    ·
                                    <a href="{{ route('users.edit', $user) }}">
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    No matching accounts.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="paging">
                <div>
                    @if($users->previousPageUrl())
                        <a href="{{ $users->previousPageUrl() }}">
                            Previous
                        </a>
                    @endif
                </div>
                <span>
                    Page {{ $users->currentPage() }} of {{ $users->lastPage() }} · {{ $users->total() }} accounts
                </span>
                <div>
                    @if($users->nextPageUrl())
                        <a href="{{ $users->nextPageUrl() }}">
                            Next
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @elseif($mode==='form')
        @php
            $selectedRole = old('role', $user->role ?? 'student');
            $selectedYear = old('student_year', $user->student_year);
            $selectedSemester = old('student_semester', $user->student_semester);
        @endphp
        <div class="card">
            <h2>
                {{ $editing ? 'Edit account' : 'Create account' }}
            </h2>
            <p class="muted">
                {{ $editing ? 'Changes to account details end other authenticated sessions.' : 'Enter a password for the user. The account will be active immediately.' }}
            </p>
            <form method="POST" action="{{ $editing ? route('users.update',$user) : route('users.store') }}">
                @csrf
                @if($editing)
                    @method('PUT')
                @endif
                <div class="grid">
                    <div class="field">
                        <label for="name">
                            Full name
                        </label>
                        <input
                            id="name"
                            name="name"
                            maxlength="100"
                            value="{{ old('name',$user->name) }}"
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
                            maxlength="255"
                            value="{{ old('email',$user->email) }}"
                            required
                        >
                    </div>
                    <div class="field">
                        <label for="university_id">
                            Student / staff ID
                        </label>
                        <input
                            id="university_id"
                            name="university_id"
                            maxlength="40"
                            value="{{ old('university_id',$user->university_id) }}"
                            required
                        >
                        <small class="muted">
                            Letters, numbers, underscores and hyphens.
                        </small>
                    </div>
                    <div class="field">
                        <label for="phone">
                            Phone
                        </label>
                        <input
                            id="phone"
                            name="phone"
                            maxlength="30"
                            value="{{ old('phone',$user->phone) }}"
                        >
                    </div>
                    <div class="field">
                        <label for="role">
                            Role
                        </label>
                        <select id="role" name="role">
                            @foreach(\App\Models\User::ROLES as $role)
                                <option value="{{ $role }}" @selected($selectedRole === $role)>
                                    {{ ucwords(str_replace('_',' ',$role)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if($editing)
                        <div class="field">
                            <label for="account_status">
                                Account status
                            </label>
                            <select id="account_status" name="account_status">
                                @foreach(\App\Models\User::STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('account_status',$user->account_status) === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="muted">
                                Accounts can be Active or Inactive.
                            </small>
                        </div>
                    @endif
                </div>
                <fieldset>
                    <legend>
                        {{ $editing ? 'Assign a new password (optional)' : 'Account password' }}
                    </legend>
                    <p class="muted">
                        {{ $editing ? 'Leave both fields blank to keep the existing password. Accounts without an assigned password need one before activation.' : 'Use 15 to 64 characters. Spaces and passphrases are allowed. Give the user their login details privately.' }}
                    </p>
                    <div class="grid">
                        <div class="field">
                            <label for="password">
                                {{ $editing ? 'New password' : 'Password' }}
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                minlength="15"
                                maxlength="64"
                                autocomplete="new-password"
                                @required(!$editing)
                            >
                        </div>
                        <div class="field">
                            <label for="password_confirmation">
                                Confirm password
                            </label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                minlength="15"
                                maxlength="64"
                                autocomplete="new-password"
                                @required(!$editing)
                            >
                        </div>
                    </div>
                </fieldset>
                <fieldset id="student-fields">
                    <legend>
                        Student academic details and eligibility
                    </legend>
                    <div class="grid">
                        <div class="field">
                            <label for="student_year">
                                Year of study
                            </label>
                            <select id="student_year" name="student_year">
                                <option value="">
                                    Select year
                                </option>
                                @foreach([1, 2, 3] as $year)
                                    <option value="{{ $year }}" @selected((string) $selectedYear === (string) $year)>
                                        Year {{ $year }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="student_semester">
                                Semester
                            </label>
                            <select id="student_semester" name="student_semester">
                                <option value="">
                                    Select semester
                                </option>
                                @foreach([1, 2, 3] as $semester)
                                    <option value="{{ $semester }}" @selected((string) $selectedSemester === (string) $semester)>
                                        Semester {{ $semester }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="muted">
                        Applies only when the selected role is Student.
                    </p>
                    <input type="hidden" name="enrollment_eligible" value="0">
                    <label class="check-label">
                        <input
                            type="checkbox"
                            name="enrollment_eligible"
                            value="1"
                            @checked((bool)old('enrollment_eligible',$user->enrollment_eligible ?? true))
                        >
                        Eligible to enroll
                    </label>
                    <label for="eligibility_reason">
                        Reason when restricted
                    </label>
                    <textarea
                        id="eligibility_reason"
                        name="eligibility_reason"
                        maxlength="500"
                        rows="3"
                    >{{ old('eligibility_reason',$user->eligibility_reason) }}</textarea>
                </fieldset>
                <div class="field" style="margin-top:18px">
                    <label for="change_reason">
                        Reason for this change{{ $editing ? ' (required)' : ' (optional)' }}
                    </label>
                    <textarea
                        id="change_reason"
                        name="change_reason"
                        maxlength="500"
                        rows="3"
                        @required($editing)
                    >{{ old('change_reason') }}</textarea>
                </div>
                <div class="actions">
                    <button>
                        {{ $editing ? 'Save changes' : 'Create account' }}
                    </button>
                    <a href="{{ route('users.index') }}">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
        <script>
            (function () {
                const role = document.getElementById('role');
                const fields = document.getElementById('student-fields');
                const year = document.getElementById('student_year');
                const semester = document.getElementById('student_semester');
        
                function updateStudentFields() {
                    const student = role.value === 'student';
                    fields.hidden = !student;
                    fields.disabled = !student;
                    year.required = student;
                    semester.required = student;
                }
        
                role.addEventListener('change', updateStudentFields);
                updateStudentFields();
            })();
        </script>
    @else
        <div class="card">
            <h2>
                {{ $user->name }}
            </h2>
            <dl>
                <dt>
                    User ID
                </dt>
                <dd>
                    {{ $user->id }}
                </dd>
                <dt>
                    University ID
                </dt>
                <dd>
                    {{ $user->university_id??'—' }}
                </dd>
                <dt>
                    Email
                </dt>
                <dd>
                    {{ $user->email }}
                </dd>
                <dt>
                    Phone
                </dt>
                <dd>
                    {{ $user->phone??'—' }}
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
                @if($user->role==='student')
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
                    <dt>
                        Enrollment eligible
                    </dt>
                    <dd>
                        {{ $user->enrollment_eligible?'Yes':'No' }}
                    </dd>
                    <dt>
                        Restriction reason
                    </dt>
                    <dd>
                        {{ $user->eligibility_reason??'—' }}
                    </dd>
                @endif
            </dl>
            <div class="actions">
                <a class="btn" href="{{ route('users.edit',$user) }}">
                    Edit account
                </a>
                <a href="{{ route('users.index') }}">
                    Back to accounts
                </a>
            </div>
            @if($user->id!==auth()->id())
                <form
                    method="POST"
                    action="{{ route('users.status',$user) }}"
                    class="status-form"
                    onsubmit="return confirm('Change account status? Records will be retained.');"
                >
                    @csrf
                    @method('PATCH')
                    <input
                        type="hidden"
                        name="account_status"
                        value="{{ $user->account_status==='inactive'?'active':'inactive' }}"
                    >
                    <div>
                        <label for="status_reason">
                            Reason for status change
                        </label>
                        <input
                            id="status_reason"
                            name="change_reason"
                            maxlength="500"
                            required
                        >
                    </div>
                    <button class="{{ $user->account_status==='inactive'?'secondary':'danger' }}">
                        {{ $user->account_status==='inactive'?'Reactivate':'Deactivate' }}
                    </button>
                </form>
            @endif
            <p class="muted">
                Deactivation preserves this account and linked university history.
            </p>
        </div>
        <div class="card">
            <h2>
                Recent changes
            </h2>
            <a href="{{ route('history.index',['subject_id'=>$user->id]) }}">
                View complete change history
            </a>
            @forelse($changes as $change)
                <p>
                    <strong>
                        {{ $change->action }}
                    </strong>
                    · {{ $change->actor_name }} · {{ $change->created_at->format('Y-m-d H:i:s') }}
                    <br>
                    {{ $change->reason }}
                </p>
            @empty
                <p>
                    No recorded changes yet.
                </p>
            @endforelse
        </div>
        @if($user->role === 'student' && isset($studentTimetable))
            <div class="card">
                <h2>Student timetable</h2>
                <p class="muted">
                    Confirmed enrollments matched with current active class schedules.
                    Times are shown as supplied by the Class Schedule service.
                </p>

                <p role="status">{{ $studentTimetable['message'] }}</p>

                @if($studentTimetable['partial'])
                    <div class="warning" role="alert">
                        This timetable is incomplete: some schedule details or enrollment pages are missing.
                    </div>
                @endif

                @if($studentTimetable['rows'])
                    <div class="table-wrap">
                        <table aria-label="Student timetable">
                            <thead>
                                <tr>
                                    <th scope="col">Term</th>
                                    <th scope="col">Day</th>
                                    <th scope="col">Start time</th>
                                    <th scope="col">Class / Course</th>
                                    <th scope="col">Section</th>
                                    <th scope="col">Lecturer</th>
                                    <th scope="col">Classroom</th>
                                    <th scope="col">Starts from</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($studentTimetable['rows'] as $slot)
                                    <tr>
                                        <td>Year {{ $slot['study_year'] }}, Semester {{ $slot['semester'] }}</td>
                                        <td>{{ $slot['day'] }}</td>
                                        <td>{{ $slot['start_time'] }}</td>
                                        <td>{{ $slot['class_name'] }}</td>
                                        <td>{{ $slot['section'] }}</td>
                                        <td>{{ $slot['lecturer_name'] }}</td>
                                        <td>{{ $slot['classroom'] }}</td>
                                        <td>{{ $slot['start_date'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
        <div class="card">
            <h2>
                Linked university records
            </h2>
            <p>
                {{ $linkedRecords['message'] }}
            </p>
            @if($linkedRecords['state']==='available' && count($linkedRecords['records']))
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>
                                    Record ID
                                </th>
                                <th>
                                    Details
                                </th>
                                <th>
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($linkedRecords['records'] as $record)
                                <tr>
                                    <td>
                                        {{ $record['id'] }}
                                    </td>
                                    <td>
                                        {{ $record['summary'] }}
                                    </td>
                                    <td>
                                        {{ $record['status'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($linkedRecords['partial'])
                <p class="warning">
                    Only the first page or first 100 records is displayed. More linked history may exist.
                </p>
            @endif
            <p class="muted">
                Account deactivation keeps university records. Service availability does not change that rule.
            </p>
        </div>
    @endif
@endsection
