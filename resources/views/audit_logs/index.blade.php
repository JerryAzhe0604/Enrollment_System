@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')

<h1 class="page-title">
    Audit Logs
</h1>

<p class="page-description">
    View recorded Class Management activities.
</p>

<div class="card">

    @if($auditLogs->isEmpty())

    <p>No audit logs found.</p>

    @else

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Description</th>
                    <th>Date & Time</th>
                </tr>
            </thead>

            <tbody>

                @foreach($auditLogs as $log)

                <tr>
                    <td>{{ $log->user_name }}</td>

                    <td>
                        {{ ucfirst($log->role) }}
                    </td>

                    <td>
                        {{ $log->action }}
                    </td>

                    <td>
                        {{ $log->module }}
                    </td>

                    <td>
                        {{ $log->description }}
                    </td>

                    <td>
                        {{ $log->created_at->format('d/m/Y H:i') }}
                    </td>
                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

    @endif

</div>

@endsection