@extends('user-management.layout')
@section('title', 'Account change history')
@section('content')
    @php
        $fieldLabels = [
            'name' => 'Name',
            'email' => 'Email',
            'university_id' => 'University ID',
            'phone' => 'Phone',
            'role' => 'Role',
            'account_status' => 'Account status',
            'enrollment_eligible' => 'Enrollment eligibility',
            'eligibility_reason' => 'Restriction reason',
            'student_year' => 'Year of study',
            'student_semester' => 'Semester',
        ];
    
        $actionLabels = [
            'account.created' => 'Account created',
            'account.updated' => 'Account updated',
            'account.status_changed' => 'Account status changed',
            'profile.updated' => 'Profile updated',
        ];
    
        $displayValue = static function ($field, $value) {
            if ($value === null || $value === '') {
                return '—';
            }
    
            if ($field === 'student_year') {
                return 'Year ' . $value;
            }
    
            if ($field === 'student_semester') {
                return 'Semester ' . $value;
            }
    
            if ($field === 'enrollment_eligible') {
                return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Eligible' : 'Restricted';
            }
    
            if (in_array($field, ['role', 'account_status'], true)) {
                return ucfirst(str_replace('_', ' ', (string) $value));
            }
    
            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }
    
            return is_scalar($value)
                ? (string) $value
                : json_encode($value, JSON_UNESCAPED_UNICODE);
        };
    @endphp
    <style>
        .history-filters {
            display:grid;
            grid-template-columns:1fr 1.3fr 1fr 1fr auto;
            gap:12px;
            align-items:end;
            margin:22px 0
        }
        .history-filters .actions {
            margin:0;
            min-height:40px
        }
        .history-entry {
            border:1px solid #dde4ed;
            border-radius:8px;
            margin:20px 0;
            overflow:hidden
        }
        .history-heading {
            display:flex;
            justify-content:space-between;
            gap:15px;
            flex-wrap:wrap;
            background:#f5f7fa;
            padding:18px 20px
        }
        .history-heading h3 {
            margin:0 0 6px;
            font-size:17px
        }
        .history-meta {
            line-height:1.6;
            font-size:14px;
            overflow-wrap:anywhere
        }
        .history-note {
            margin:0;
            padding:12px 20px;
            background:#eef5fc;
            color:#34516d
        }
        .history-table {
            table-layout:fixed
        }
        .history-table th:first-child {
            width:26%
        }
        .history-table th,.history-table td {
            padding:13px 20px;
            overflow-wrap:anywhere;
            white-space:pre-wrap
        }
        .history-reason {
            padding:15px 20px;
            background:#fafbfd;
            overflow-wrap:anywhere;
            white-space:pre-wrap
        }
        .history-empty {
            text-align:center;
            padding:35px 15px;
            color:#64748b
        }
        @media(max-width:800px) {
            .history-filters {
                grid-template-columns:1fr 1fr
            }
            .history-filters .actions {
                grid-column:1/-1
            }
            .history-table th,.history-table td {
                padding:11px 10px
            }
        }
        @media(max-width:480px) {
            .history-filters {
                grid-template-columns:1fr
            }
        }
    </style>
    <div class="card">
        <h2>
            Account change history
        </h2>
        <p class="muted">
            View who changed an account, what changed, and the reason. History is read-only.
        </p>
        <form method="GET" action="{{ route('history.index') }}" class="history-filters">
            <div>
                <label for="subject_id">
                    User ID
                </label>
                <input
                    id="subject_id"
                    name="subject_id"
                    type="number"
                    min="1"
                    value="{{ request('subject_id') }}"
                >
            </div>
            <div>
                <label for="action">
                    Action
                </label>
                <select id="action" name="action">
                    <option value="">
                        All actions
                    </option>
                    @foreach($actionLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('action') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                    @if(request('action') && !array_key_exists(request('action'), $actionLabels))
                        <option value="{{ request('action') }}" selected>
                            {{ request('action') }}
                        </option>
                    @endif
                </select>
            </div>
            <div>
                <label for="from">
                    From date
                </label>
                <input
                    id="from"
                    name="from"
                    type="date"
                    value="{{ request('from') }}"
                >
            </div>
            <div>
                <label for="to">
                    To date
                </label>
                <input
                    id="to"
                    name="to"
                    type="date"
                    value="{{ request('to') }}"
                >
            </div>
            <div class="actions">
                <button type="submit">
                    Filter
                </button>
                <a href="{{ route('history.index') }}">
                    Clear
                </a>
            </div>
        </form>
        @forelse($logs as $log)
            @php
                        $oldValues = $log->old_values ?? [];
                        $newValues = $log->new_values ?? [];
                        $fields = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
                        $actionTitle = $actionLabels[$log->action]
                            ?? ucwords(str_replace(['.', '_'], ' ', $log->action));
                    @endphp
            <section class="history-entry" aria-labelledby="history-log-{{ $log->id }}">
                <div class="history-heading">
                    <div>
                        <h3 id="history-log-{{ $log->id }}">
                            {{ $actionTitle }}
                        </h3>
                        <div class="history-meta">
                            <strong>
                                {{ $log->subject_name }}
                            </strong>
                            · User ID: {{ $log->subject_user_id ?? 'Unavailable' }}
                        </div>
                    </div>
                    <div class="history-meta">
                        <div>
                            {{ $log->created_at->format('Y-m-d H:i:s') }}
                        </div>
                        <div>
                            Changed by
                            <strong>
                                {{ $log->actor_name }}
                            </strong>
                            @if($log->actor_id !== null)
                                (ID: {{ $log->actor_id }})
                            @endif
                        </div>
                    </div>
                </div>
                @if($log->action === 'account.created')
                    <p class="history-note">
                        This account was newly created, so there are no previous values.
                    </p>
                @endif
                <div class="table-wrap">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">
                                    Field
                                </th>
                                <th scope="col">
                                    Previous value
                                </th>
                                <th scope="col">
                                    New value
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($fields as $field)
                                <tr>
                                    <th scope="row">
                                        {{ $fieldLabels[$field] ?? ucwords(str_replace('_', ' ', $field)) }}
                                    </th>
                                    <td>
                                        {{ $displayValue($field, $oldValues[$field] ?? null) }}
                                    </td>
                                    <td>
                                        {{ $displayValue($field, $newValues[$field] ?? null) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3">
                                        No field changes recorded.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="history-reason">
                    <strong>
                        Reason:
                    </strong>
                    {{ $log->reason ?: 'No reason provided.' }}
                </div>
            </section>
        @empty
            <div class="history-empty">
                No matching changes.
            </div>
        @endforelse
        <div class="paging">
            <div>
                @if($logs->previousPageUrl())
                    <a href="{{ $logs->previousPageUrl() }}">
                        Previous
                    </a>
                @endif
            </div>
            <span>
                Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }} · {{ $logs->total() }} records
            </span>
            <div>
                @if($logs->nextPageUrl())
                    <a href="{{ $logs->nextPageUrl() }}">
                        Next
                    </a>
                @endif
            </div>
        </div>
    </div>
@endsection
