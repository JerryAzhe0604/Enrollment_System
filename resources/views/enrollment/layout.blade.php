<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'Student Enrollment')</title>

        <style>
            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                font-family: Arial, sans-serif;
                background: #f4f6f9;
                color: #263445;
            }

            header {
                padding: 20px;
                background: #1e3a5f;
                color: white;
            }

            nav {
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 20px;
                padding: 15px 20px;
                background: white;
            }

            nav form {
                margin-left: auto;
            }

            main {
                max-width: 1200px;
                margin: 25px auto;
                padding: 0 20px;
            }

            .card {
                background: white;
                padding: 22px;
                margin-bottom: 20px;
                border-radius: 8px;
            }

            .summary {
                display: flex;
                flex-wrap: wrap;
                gap: 20px;
            }

            .summary .card {
                flex: 1;
                min-width: 200px;
            }

            .table-wrap {
                overflow-x: auto;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            th, td {
                padding: 14px;
                text-align: left;
                border-bottom: 1px solid #ddd;
            }

            th {
                background: #f5f7fa;
            }

            a {
                color: #1e3a5f;
            }

            .btn {
                display: inline-block;
                padding: 10px 14px;
                background: #1e3a5f;
                color: white;
                border: 0;
                border-radius: 5px;
                text-decoration: none;
                cursor: pointer;
            }

            .warning {
                padding: 15px;
                margin-bottom: 20px;
                background: #fff2cd;
                border-radius: 5px;
            }

            li {
                margin-bottom: 12px;
            }

            @media (max-width: 600px) {
                nav form {
                    margin-left: 0;
                }
            }
        </style>
    </head>
    <body>
        <header>
            <h2>TARUMT Student Class Enrollment</h2>
        </header>

        <nav>
            <span>{{ auth()->user()->name }}</span>

            <a href="{{ route('enrollment.index') }}">Enrollment</a>
            <a href="{{ route('profile.edit') }}">My Profile</a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn">Log Out</button>
            </form>
        </nav>

        <main>
            @if ($errors->any())
            <div class="warning" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @yield('content')
        </main>
    </body>
</html>