<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            @yield('title', 'User Management') - TARUMT
        </title>
        <style>
            * {
                box-sizing:border-box
            }
            body {
                margin:0;
                font:15px Arial,sans-serif;
                color:#263445;
                background:#f4f6f9
            }
            header {
                background:#1e3a5f;
                color:white;
                padding:20px 5%
            }
            header h1 {
                font-size:21px;
                margin:0 0 8px
            }
            nav {
                background:white;
                padding:14px 5%;
                display:flex;
                gap:18px;
                align-items:center;
                flex-wrap:wrap;
                border-bottom:1px solid #ddd
            }
            a {
                color:#234f80
            }
            nav a {
                text-decoration:none
            }
            nav form {
                margin-left:auto
            }
            main {
                max-width:1150px;
                margin:28px auto;
                padding:0 18px
            }
            .card {
                background:white;
                border:1px solid #e1e6ed;
                border-radius:8px;
                padding:24px;
                margin-bottom:22px
            }
            h2 {
                margin-top:0
            }
            .muted {
                color:#64748b
            }
            .grid {
                display:grid;
                grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
                gap:18px
            }
            label {
                display:block;
                font-weight:bold;
                margin:0 0 7px
            }
            input:not([type=checkbox]),select,textarea {
                width:100%;
                padding:11px;
                border:1px solid #bbc5d1;
                border-radius:5px;
                font:inherit
            }
            input:focus,select:focus,textarea:focus {
                outline:2px solid #729ac9;
                outline-offset:1px
            }
            .field {
                margin-bottom:18px
            }
            button,.btn {
                display:inline-block;
                padding:10px 14px;
                background:#1e3a5f;
                color:white;
                border:0;
                border-radius:5px;
                cursor:pointer;
                font:inherit;
                text-decoration:none
            }
            .secondary {
                background:#64748b
            }
            .danger {
                background:#a92e38
            }
            .actions {
                display:flex;
                gap:10px;
                flex-wrap:wrap;
                align-items:center;
                margin-top:18px
            }
            .success,.warning,.errors {
                padding:14px 18px;
                border-radius:5px;
                margin:16px 0
            }
            .success {
                background:#d4edda
            }
            .warning {
                background:#fff2cd
            }
            .errors {
                background:#f8d7da
            }
            .table-wrap {
                overflow:auto
            }
            table {
                border-collapse:collapse;
                width:100%;
                font-size:14px
            }
            th,td {
                text-align:left;
                padding:13px 10px;
                border-bottom:1px solid #e4e8ee;
                vertical-align:top
            }
            th {
                background:#f5f7fa
            }
            .badge {
                background:#e5edf7;
                padding:4px 8px;
                border-radius:12px;
                white-space:nowrap
            }
            .badge.inactive {
                background:#f8d7da
            }
            .badge.active {
                background:#d4edda
            }
            .paging {
                display:flex;
                justify-content:space-between;
                align-items:center;
                margin-top:18px
            }
            pre {
                white-space:pre-wrap;
                word-break:break-word;
                background:#f4f6f9;
                padding:14px
            }
            dl {
                display:grid;
                grid-template-columns:minmax(130px,200px) 1fr;
                gap:12px
            }
            dt {
                font-weight:bold
            }
            dd {
                margin:0;
                overflow-wrap:anywhere
            }
        </style>
    </head>
    <body>
        <header>
            <h1>
                TARUMT Class Enrollment System
            </h1>
            <div>
                User Management
            </div>
        </header>
        @auth
            <nav>
                <span class="muted">
                    {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
                </span>
                <a href="{{ route('profile.edit') }}">
                    My profile
                </a>
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('users.index') }}">
                        Manage users
                    </a>
                    <a href="{{ route('history.index') }}">
                        Change history
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="secondary">
                        Log out
                    </button>
                </form>
            </nav>
        @endauth
        <main>
            @if(session('status'))
                <div class="success" role="status">
                    {{ session('status') }}
                </div>
            @endif
            @if(session('warning'))
                <div class="warning" role="alert">
                    {{ session('warning') }}
                </div>
            @endif
            @if($errors->any())
                <div class="errors" role="alert">
                    <strong>
                        Please correct the following:
                    </strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>
                                {{ $error }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
        <script>
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        </script>
    </body>
</html>
