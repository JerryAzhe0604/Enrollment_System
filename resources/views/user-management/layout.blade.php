<!doctype html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'User Management') - TARUMT</title>

        <style>
            * {
                box-sizing: border-box;
            }

            [hidden] {
                display: none !important;
            }

            body {
                margin: 0;
                font: 15px/1.5 Arial, sans-serif;
                color: #263445;
                background: #f4f6f9;
            }

            header {
                padding: 20px 5%;
                color: white;
                background: #1e3a5f;
            }

            header h1 {
                margin: 0 0 8px;
                font-size: 21px;
            }

            nav {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 12px 18px;
                padding: 14px 5%;
                background: white;
                border-bottom: 1px solid #dde4ed;
            }

            a {
                color: #234f80;
                overflow-wrap: anywhere;
            }

            nav a {
                text-decoration: none;
            }

            nav form {
                margin-left: auto;
            }

            main {
                max-width: 1150px;
                margin: 28px auto;
                padding: 0 18px;
            }

            .card {
                min-width: 0;
                margin-bottom: 22px;
                padding: 24px;
                background: white;
                border: 1px solid #e1e6ed;
                border-radius: 8px;
            }

            h2 {
                margin: 0 0 16px;
                line-height: 1.3;
            }

            .muted {
                color: #64748b;
            }

            small {
                display: block;
                margin-top: 6px;
                font-size: 13px;
            }

            .grid {
                display: grid;
                grid-template-columns:
                    repeat(auto-fit, minmax(min(100%, 240px), 1fr));
                gap: 18px;
            }

            .grid > *,
            .filter-form > *,
            .history-filters > *,
            .status-form > * {
                min-width: 0;
            }

            label {
                display: block;
                margin: 0 0 7px;
                font-weight: bold;
            }

            input:not([type="checkbox"]):not([type="hidden"]),
            select,
            textarea {
                width: 100%;
                min-width: 0;
                min-height: 44px;
                margin: 0;
                padding: 10px 12px;
                border: 1px solid #bbc5d1;
                border-radius: 5px;
                background: white;
                color: inherit;
                font: inherit;
                line-height: 1.4;
            }

            textarea {
                display: block;
                resize: vertical;
            }

            input:focus-visible,
            select:focus-visible,
            textarea:focus-visible,
            button:focus-visible,
            a:focus-visible {
                outline: 2px solid #527eaf;
                outline-offset: 3px;
            }

            .field {
                margin-bottom: 18px;
            }

            .grid > .field {
                margin-bottom: 0;
            }

            fieldset {
                min-width: 0;
                margin: 22px 0 0;
                padding: 18px;
                border: 1px solid #d6dee8;
                border-radius: 6px;
            }

            legend {
                padding: 0 8px;
                font-weight: bold;
            }

            fieldset > p:first-of-type {
                margin-top: 0;
            }

            .check-label {
                display: flex;
                align-items: center;
                gap: 9px;
                margin: 18px 0;
            }

            .check-label input {
                width: 18px;
                height: 18px;
                margin: 0;
                flex: 0 0 18px;
            }

            button,
            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 44px;
                padding: 10px 14px;
                border: 1px solid transparent;
                border-radius: 5px;
                background: #1e3a5f;
                color: white;
                font: inherit;
                line-height: 1.4;
                text-decoration: none;
                cursor: pointer;
            }

            .secondary,
            .btn-secondary {
                background: #64748b;
            }

            .danger {
                background: #a92e38;
            }

            .actions,
            .filter-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
            }

            .actions {
                margin-top: 20px;
            }

            .filter-form {
                display: grid;
                grid-template-columns:
                    minmax(200px, 2fr)
                    repeat(2, minmax(130px, 1fr))
                    auto;
                align-items: end;
                gap: 14px;
                margin: 22px 0;
            }

            .filter-actions {
                min-height: 44px;
            }

            .status-form {
                display: grid;
                grid-template-columns: minmax(220px, 560px) auto;
                align-items: end;
                justify-content: start;
                gap: 12px;
                margin-top: 24px;
            }

            .status-form > button {
                align-self: end;
            }

            .success,
            .warning,
            .errors,
            .alert-success,
            .alert-error {
                margin: 16px 0;
                padding: 14px 18px;
                border-radius: 5px;
                overflow-wrap: anywhere;
            }

            .success,
            .alert-success {
                background: #d4edda;
            }

            .warning {
                background: #fff2cd;
            }

            .errors,
            .alert-error {
                background: #f8d7da;
            }

            .table-wrap {
                max-width: 100%;
                overflow-x: auto;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 14px;
            }

            th,
            td {
                padding: 13px 10px;
                border-bottom: 1px solid #e4e8ee;
                text-align: left;
                vertical-align: top;
                overflow-wrap: anywhere;
            }

            th {
                background: #f5f7fa;
            }

            .badge {
                display: inline-block;
                padding: 4px 8px;
                border-radius: 12px;
                background: #e5edf7;
                white-space: nowrap;
            }

            .badge.inactive {
                background: #f8d7da;
            }

            .badge.active {
                background: #d4edda;
            }

            .paging {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                margin-top: 18px;
            }

            pre {
                padding: 14px;
                background: #f4f6f9;
                white-space: pre-wrap;
                word-break: break-word;
            }

            dl {
                display: grid;
                grid-template-columns:
                    minmax(130px, 200px) minmax(0, 1fr);
                gap: 12px;
            }

            dt {
                font-weight: bold;
            }

            dd {
                margin: 0;
                overflow-wrap: anywhere;
            }

            .auth-shell {
                max-width: 500px;
                margin: 24px auto;
            }

            .auth-submit {
                width: 100%;
            }

            .password-control {
                position: relative;
                width: 100%;
            }

            .password-control input {
                padding-right: 54px !important;
            }

            .password-control input::-ms-reveal,
            .password-control input::-ms-clear {
                display: none;
            }

            .password-toggle {
                position: absolute;
                top: 50%;
                right: 3px;
                width: 40px;
                height: 38px;
                min-height: 0;
                padding: 8px;
                border: 0;
                background: transparent;
                color: #526881;
                transform: translateY(-50%);
            }

            .password-toggle:hover {
                background: #edf2f8;
                color: #1e3a5f;
            }

            .password-toggle svg {
                display: block;
                width: 22px;
                height: 22px;
                pointer-events: none;
            }

            @media (max-width: 800px) {
                .filter-form {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            @media (max-width: 600px) {
                header,
                nav {
                    padding-right: 18px;
                    padding-left: 18px;
                }

                main {
                    margin-top: 18px;
                    padding: 0 12px;
                }

                .card {
                    padding: 18px;
                }

                .filter-form,
                .status-form {
                    grid-template-columns: minmax(0, 1fr);
                }

                .status-form > button {
                    justify-self: start;
                }

                dl {
                    grid-template-columns: minmax(0, 1fr);
                    gap: 4px;
                }

                dd {
                    margin-bottom: 12px;
                }

                fieldset {
                    padding: 14px;
                }

                .table-wrap > table {
                    min-width: 560px;
                }
            }
        </style>

        <link
            rel="stylesheet"
            href="{{ asset('css/timetable.css') }}"
            >

        @stack('styles')
    </head>

    <body>
        <header>
            <h1>TARUMT Class Enrollment System</h1>

            <div>
                {{ auth()->user()?->role === 'student'
                ? 'Student Portal'
                : 'User Management' }}
            </div>
        </header>

        @auth
        <nav>
            <span class="muted">
                {{ auth()->user()->name }}
                ({{ ucfirst(auth()->user()->role) }})
            </span>

            @if (auth()->user()->role === 'student')
            <a href="{{ route('enrollment.index') }}">
                Enrollment
            </a>
            @endif

            @if (in_array(auth()->user()->role, ['admin', 'lecturer'], true))
            <a href="{{ route('dashboard') }}">
                Dashboard
            </a>
            @endif

            <a href="{{ route('profile.edit') }}">
                My Profile
            </a>

            @if (auth()->user()->isAdmin())
            <a href="{{ route('users.index') }}">
                Manage users
            </a>

            <a href="{{ route('history.index') }}">
                Change history
            </a>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="secondary">
                    Log Out
                </button>
            </form>
        </nav>
        @endauth

        <main>
            @if (session('status'))
            <div class="success" role="status">
                {{ session('status') }}
            </div>
            @endif

            @if (session('warning'))
            <div class="warning" role="alert">
                {{ session('warning') }}
            </div>
            @endif

            @if (
            $errors->any()
            && !request()->routeIs(
            'enrollment.timeslots',
            'enrollment.review'
            )
            )
            <div class="errors" role="alert">
                <strong>Please correct the following:</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @yield('content')
        </main>

        <script>
            (() => {
                const controls = [];
                const svgNamespace = 'http://www.w3.org/2000/svg';

                function makeEyeIcon() {
                    const icon = document.createElementNS(svgNamespace, 'svg');

                    icon.setAttribute('viewBox', '0 0 24 24');
                    icon.setAttribute('fill', 'none');
                    icon.setAttribute('stroke', 'currentColor');
                    icon.setAttribute('stroke-width', '1.8');
                    icon.setAttribute('stroke-linecap', 'round');
                    icon.setAttribute('stroke-linejoin', 'round');
                    icon.setAttribute('aria-hidden', 'true');
                    icon.setAttribute('focusable', 'false');

                    const outline = document.createElementNS(svgNamespace, 'path');

                    outline.setAttribute(
                            'd',
                            'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z'
                            );

                    const pupil = document.createElementNS(svgNamespace, 'circle');

                    pupil.setAttribute('cx', '12');
                    pupil.setAttribute('cy', '12');
                    pupil.setAttribute('r', '3');

                    const slash = document.createElementNS(svgNamespace, 'path');

                    slash.setAttribute('d', 'M4 4l16 16');
                    slash.style.display = 'none';

                    icon.append(outline, pupil, slash);

                    return {icon, slash};
                }

                document.querySelectorAll('input[type="password"]')
                        .forEach((input, index) => {
                            if (!input.id) {
                                input.id = 'password-field-' + (index + 1);
                            }

                            const label =
                                    input.labels?.[0]?.textContent
                                    .trim()
                                    .replace(/\s+/g, ' ')
                                    || 'password';

                            const wrapper = document.createElement('div');

                            wrapper.className = 'password-control';
                            input.before(wrapper);
                            wrapper.append(input);

                            const button = document.createElement('button');

                            button.type = 'button';
                            button.className = 'password-toggle';
                            button.setAttribute('aria-controls', input.id);

                            const {icon, slash} = makeEyeIcon();

                            button.append(icon);
                            wrapper.append(button);

                            function setVisibility(visible) {
                                input.type = visible ? 'text' : 'password';

                                button.setAttribute(
                                        'aria-pressed',
                                        String(visible)
                                        );

                                button.setAttribute(
                                        'aria-label',
                                        (visible ? 'Hide ' : 'Show ') + label
                                        );

                                button.title =
                                        (visible ? 'Hide' : 'Show') + ' password';

                                slash.style.display = visible ? '' : 'none';
                            }

                            setVisibility(false);

                            button.addEventListener('click', () => {
                                setVisibility(input.type === 'password');
                            });

                            controls.push(() => setVisibility(false));
                        });

                const hidePasswords = () => {
                    controls.forEach(hide => hide());
                };

                document.querySelectorAll('form').forEach(form => {
                    form.addEventListener('submit', hidePasswords);
                });

                window.addEventListener('pageshow', event => {
                    hidePasswords();

                    if (event.persisted) {
                        window.location.reload();
                    }
                });

                window.addEventListener('pagehide', hidePasswords);
            })();
        </script>
    </body>
</html>