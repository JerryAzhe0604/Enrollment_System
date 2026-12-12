<!DOCTYPE html>
<html lang="en">

    <head>

        <meta charset="UTF-8">

        <meta name="viewport"
              content="width=device-width, initial-scale=1.0">

        <title>@yield('title', 'Enrollment System')</title>


        <style>

            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }


            body {
                font-family: Arial, sans-serif;
                background-color: #f4f6f9;
                color: #333;
            }


            /* =========================
               Sidebar
            ========================== */

            .sidebar {
                width: 240px;
                height: 100vh;

                position: fixed;

                left: 0;
                top: 0;

                background-color: #1e3a5f;

                color: white;
            }


            .sidebar-title {
                padding: 25px 20px;

                font-size: 20px;

                font-weight: bold;

                border-bottom:
                    1px solid rgba(255, 255, 255, 0.1);
            }


            .sidebar-menu {
                padding: 20px 0;
            }


            .sidebar-menu a {
                display: block;

                padding: 14px 20px;

                color: #dce6f2;

                text-decoration: none;
            }


            .sidebar-menu a:hover {
                background-color: #294f7a;

                color: white;
            }


            /* =========================
               Main Area
            ========================== */

            .main {
                margin-left: 240px;

                min-height: 100vh;
            }


            /* =========================
               Topbar
            ========================== */

            .topbar {
                height: 65px;

                background-color: white;

                display: flex;

                align-items: center;

                justify-content: space-between;

                padding: 0 30px;

                border-bottom: 1px solid #ddd;
            }


            .topbar-title {
                font-weight: bold;

                color: #1e3a5f;
            }


            .user-area {
                display: flex;

                align-items: center;

                gap: 15px;
            }


            .user-info {
                color: #555;

                font-size: 14px;
            }


            /* =========================
               Page Content
            ========================== */

            .content {
                padding: 30px;
            }


            .page-title {
                margin-bottom: 5px;

                color: #1e3a5f;
            }


            .page-description {
                color: #777;

                margin-bottom: 25px;
            }


            /* =========================
               Card
            ========================== */

            .card {
                background-color: white;

                border-radius: 8px;

                padding: 25px;

                box-shadow:
                    0 2px 8px rgba(0, 0, 0, 0.08);
            }


            /* =========================
               Buttons
            ========================== */

            .btn {
                display: inline-block;

                padding: 9px 15px;

                border-radius: 5px;

                border: none;

                cursor: pointer;

                text-decoration: none;

                font-size: 14px;

                font-family: inherit;
            }


            .btn-primary {
                background-color: #1e3a5f;

                color: white;
            }


            .btn-primary:hover {
                background-color: #294f7a;
            }


            .btn-edit {
                background-color: #f0ad4e;

                color: white;
            }


            .btn-delete {
                background-color: #d9534f;

                color: white;
            }


            .btn-secondary {
                background-color: #6c757d;

                color: white;
            }


            .btn-secondary:hover {
                background-color: #5a6268;
            }


            /* =========================
               Table
            ========================== */

            table {
                width: 100%;

                border-collapse: collapse;

                margin-top: 20px;
            }


            th {
                background-color: #f5f7fa;

                text-align: left;

                padding: 13px;

                border-bottom: 2px solid #ddd;

                color: #555;
            }


            td {
                padding: 13px;

                border-bottom: 1px solid #eee;
            }


            tr:hover {
                background-color: #fafafa;
            }


            /* =========================
               Status
            ========================== */

            .status-active {
                background-color: #d4edda;

                color: #155724;

                padding: 5px 10px;

                border-radius: 20px;

                font-size: 13px;
            }


            .status-cancelled {
                background-color: #f8d7da;

                color: #721c24;

                padding: 5px 10px;

                border-radius: 20px;

                font-size: 13px;
            }


            /* =========================
               Alert
            ========================== */

            .alert-success {
                background-color: #d4edda;

                color: #155724;

                padding: 12px 15px;

                margin-bottom: 20px;

                border-radius: 5px;
            }


            /* =========================
               Forms
            ========================== */

            .form-group {
                margin-bottom: 20px;
            }


            .form-group label {
                display: block;

                margin-bottom: 8px;

                font-weight: bold;

                color: #444;
            }


            .form-control {
                width: 100%;

                padding: 11px 12px;

                border: 1px solid #ccc;

                border-radius: 5px;

                font-size: 14px;

                background-color: white;
            }


            .form-control:focus {
                outline: none;

                border-color: #1e3a5f;
            }


            .form-help {
                display: block;

                margin-top: 6px;

                color: #888;

                font-size: 12px;
            }


            /* =========================
               Form Buttons
            ========================== */

            .form-actions {
                display: flex;

                justify-content: flex-end;

                gap: 10px;

                margin-top: 25px;
            }


            /* =========================
               Error Message
            ========================== */

            .alert-error {
                background-color: #f8d7da;

                color: #721c24;

                padding: 15px 20px;

                margin-bottom: 20px;

                border-radius: 5px;
            }


            .alert-error ul {
                margin-top: 10px;

                margin-left: 20px;
            }


            /* =========================
               Dropdown
            ========================== */

            select {
                width: 100%;

                padding: 12px 14px;

                border: 1px solid #d1d5db;

                border-radius: 6px;

                background-color: #ffffff;

                font-size: 15px;

                font-family: inherit;

                color: #333;

                cursor: pointer;

                transition:
                    border-color 0.2s ease,
                    box-shadow 0.2s ease;
            }


            select:focus {
                outline: none;

                border-color: #23466f;

                box-shadow:
                    0 0 0 3px rgba(35, 70, 111, 0.12);
            }


            select:hover {
                border-color: #9ca3af;
            }


            select:invalid {
                color: #777;
            }


            select option {
                color: #333;

                background-color: #ffffff;
            }


            /* =========================
               Search and Filter
            ========================== */

            .filter-form {
                display: flex;

                align-items: center;

                gap: 10px;

                margin: 20px 0;
            }


            .filter-input,
            .filter-select {
                height: 42px;

                padding: 0 12px;

                border: 1px solid #d1d5db;

                border-radius: 6px;

                background: #ffffff;

                font-size: 14px;

                font-family: inherit;
            }


            .filter-input {
                width: 250px;
            }


            .filter-select {
                width: 180px;

                cursor: pointer;
            }


            .filter-input:focus,
            .filter-select:focus {
                outline: none;

                border-color: #23466f;

                box-shadow:
                    0 0 0 3px rgba(35, 70, 111, 0.12);
            }


            .btn-reset {
                background: #6b7280;

                color: white;

                text-decoration: none;
            }


            .btn-reset:hover {
                background: #4b5563;
            }


            /* =========================
               Class Table
            ========================== */

            .card table {
                width: 100%;

                border-collapse: collapse;
            }


            .card table th {
                text-align: left;

                font-size: 14px;

                font-weight: 600;

                color: #4b5563;

                padding: 16px 18px;

                background: #f8fafc;

                border-bottom: 1px solid #e5e7eb;

                white-space: nowrap;
            }


            .card table td {
                padding: 18px;

                vertical-align: middle;

                border-bottom: 1px solid #edf0f3;
            }


            .card table tbody tr {
                transition:
                    background-color 0.15s ease;
            }


            .card table tbody tr:hover {
                background: #f8fafc;
            }


            /* =========================
               Lecturer
            ========================== */

            .lecturer-cell {
                min-width: 190px;
            }


            .lecturer-info {
                display: flex;

                flex-direction: column;

                gap: 4px;
            }


            .lecturer-name {
                font-weight: 600;

                color: #1f2937;

                white-space: nowrap;
            }


            .lecturer-id {
                width: fit-content;

                padding: 3px 8px;

                border-radius: 6px;

                background: #eef2f7;

                color: #64748b;

                font-size: 12px;

                font-weight: 600;
            }


            /* =========================
               Actions
            ========================== */

            .table-actions {
                display: flex;

                align-items: center;

                gap: 8px;

                white-space: nowrap;
            }


            .table-actions form {
                margin: 0;
            }


            .table-actions .btn {
                margin: 0;
            }


            /* =========================
               Status
            ========================== */

            .status-active,
            .status-cancelled {
                display: inline-flex;

                align-items: center;

                justify-content: center;

                min-width: 70px;

                padding: 6px 12px;

                border-radius: 20px;

                font-size: 13px;

                font-weight: 600;
            }


            .status-active {
                background: #dcfce7;

                color: #166534;
            }


            .status-cancelled {
                background: #fee2e2;

                color: #991b1b;
            }


            /* =========================
               Prevent Important Values
               From Wrapping
            ========================== */

            .card table td:nth-child(2),
            .card table td:nth-child(4),
            .card table td:nth-child(5),
            .card table td:nth-child(6),
            .card table td:nth-child(7) {
                white-space: nowrap;
            }

            /* =========================================================
   WEEKLY TIMETABLE
   ========================================================= */

            .timetable-scroll {
                width: 100%;
                overflow-x: auto;
                margin-top: 20px;
            }

            .timetable {
                min-width: 1100px;
                border: 1px solid #d5dce5;
                border-radius: 6px;
                overflow: hidden;
                background: white;
            }

            .timetable-row {
                display: grid;
                grid-template-columns: 110px minmax(0, 1fr);
                border-bottom: 1px solid #d5dce5;
            }

            .timetable-row:last-child {
                border-bottom: none;
            }

            .day-label {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 12px 8px;
                background: #e6ecf3;
                font-weight: 600;
                border-right: 1px solid #d5dce5;
                text-align: center;
            }

            .hour-labels {
                display: grid;
                background: #f5f7fa;
            }

            .hour-label {
                padding: 12px 4px;
                text-align: center;
                border-right: 1px solid #d5dce5;
                font-size: 13px;
                font-weight: 600;
            }

            .hour-label:last-child {
                border-right: none;
            }

            .day-slots {
                display: grid;
                grid-auto-flow: row dense;
                gap: 6px 0;
                min-height: 100px;
                padding: 6px 0;

                background-image: linear-gradient(
                    to right,
                    #d5dce5 1px,
                    transparent 1px
                    );
            }

            .class-block {
                margin: 0 3px;
                padding: 10px 8px;
                border-radius: 5px;
                background: #2563a6;
                color: white;
                text-align: center;
                overflow: hidden;
                overflow-wrap: anywhere;
                font-size: 13px;
                line-height: 1.4;
                min-height: 75px;
            }

            .class-block strong {
                display: block;
                margin-bottom: 4px;
            }

            .class-block p {
                margin: 4px 0;
            }

            .class-block small {
                display: block;
                margin-top: 4px;
                opacity: 0.9;
            }

            .timetable-empty {
                padding: 30px;
                text-align: center;
                color: #64748b;
            }

            .pagination-container {
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 8px;
                margin-top: 20px;
            }

            .pagination-button,
            .pagination-active,
            .pagination-disabled {
                padding: 8px 12px;
                border-radius: 5px;
                text-decoration: none;
                font-size: 14px;
            }

            .pagination-button {
                background: #ffffff;
                border: 1px solid #d5dce5;
                color: #2563a6;
            }

            .pagination-button:hover {
                background: #f1f5f9;
            }

            .pagination-active {
                background: #2563a6;
                border: 1px solid #2563a6;
                color: white;
            }

            .pagination-disabled {
                background: #f5f5f5;
                border: 1px solid #d5dce5;
                color: #999;
            }

        </style>

    </head>


    <body>


        <!-- =========================
             Sidebar
        ========================== -->

        <div class="sidebar">

            <div class="sidebar-title">
                Enrollment System
            </div>


            <div class="sidebar-menu">


                <!-- Dashboard -->

                <a href="{{ route('dashboard') }}">
                    Dashboard
                </a>


                <!-- Course Management -->

                <a href="{{ route('courses.index') }}">
                    Courses Management
                </a>


                <!-- Class Management -->

                <a href="{{ route('classes.index') }}">
                    Class Management
                </a>


                <!-- Class Schedule Management -->

                <a href="{{ route('class-schedules.index') }}">
                    Class Schedule Management
                </a>


                <!-- Students - Module Not Completed Yet -->

                <a href="#">
                    Students
                </a>


                <!-- Enrollment - Module Not Completed Yet -->

                <a href="#">
                    Enrollment
                </a>


            </div>

        </div>



        <!-- =========================
             Main Area
        ========================== -->

        <div class="main">


            <!-- =========================
                 Topbar
            ========================== -->

            <div class="topbar">


                <div class="topbar-title">

                    University Enrollment Management System

                </div>


                <!-- Logged-in User Information -->

                <div class="user-area">


                    <div class="user-info">

                        {{ auth()->user()->name }}

                        ({{ ucfirst(auth()->user()->role) }})

                    </div>


                    <!-- Logout -->

                    <form method="POST"
                          action="{{ route('logout') }}">

                        @csrf


                        <button type="submit"
                                class="btn btn-secondary">

                            Logout

                        </button>

                    </form>


                </div>


            </div>



            <!-- =========================
                 Page Content
            ========================== -->

            <div class="content">

                @yield('content')

            </div>


        </div>


    </body>

</html>