<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Admin Panel</title>

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css"
    >

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Tahoma, sans-serif;
        }

        body {
            display: flex;
            flex-direction: row;
            height: 100vh;
            overflow: hidden;
            background-color: #121212;
        }

        /* Sidebar */

        .sidebar {
            display: flex;
            flex-direction: column;
            width: 200px;
            flex-shrink: 0;
            color: #ffffff;
            background-color: #0b0c10;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-brand {
            padding: 14px;
            background-color: #0b0c10;
            font-size: 20px;
            font-weight: bold;
            text-align: center;
        }

        .sidebar-menu {
            flex: 1;
            padding: 10px 0;
            list-style: none;
        }

        .sidebar-menu li a {
            display: block;
            padding: 15px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: background-color 0.3s, color 0.3s;
        }

        .sidebar-menu li a:hover,
        .sidebar-menu li.active a {
            color: #ffffff;
            background-color: #3a3939;
        }

        .sidebar-menu li a i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        /* Main Layout */

        .main-wrapper {
            display: flex;
            flex: 1;
            flex-direction: column;
            min-width: 0;
            overflow-y: auto;
            color: #ffffff;
        }

        /* Top Navbar */

        .top-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 60px;
            padding: 8px 24px;
            background-color: #0b0c10;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            direction: ltr;
        }

        .navbar-left,
        .navbar-right {
            display: flex;
            align-items: center;
        }

        .navbar-right {
            gap: 18px;
        }

        /* Search */

        .global-search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .global-search-box .search-icon {
            position: absolute;
            left: 12px;
            color: #666666;
            font-size: 14px;
        }

        .global-search-box input {
            width: 260px;
            padding: 8px 16px 8px 36px;
            color: #ffffff;
            background-color: #1f2833;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            outline: none;
            font-size: 13px;
            transition: width 0.3s, border-color 0.3s;
        }

        .global-search-box input:focus {
            width: 320px;
            border-color: #45f3ff;
            box-shadow: 0 0 8px rgba(69, 243, 255, 0.2);
        }

        /* Navbar Tools */

        .nav-tool-btn {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 6px;
            color: #c5a880;
            background: none;
            border: none;
            font-size: 18px;
            text-decoration: none;
            cursor: pointer;
            transition: color 0.2s;
        }

        .nav-tool-btn:hover {
            color: #ffffff;
        }

        .notification-bell-container {
            position: relative;
        }

        .bell-badge {
            position: absolute;
            top: 2px;
            right: 2px;
            padding: 2px 5px;
            color: #ffffff;
            background-color: #e74c3c;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            line-height: 1;
        }

        /* Admin Profile Dropdown */

        .admin-dropdown {
            position: relative;
        }

        .admin-profile-wrapper {
            display: flex;
            align-items: center;
            padding: 6px 14px;
            color: #ffffff;
            background-color: #1f2833;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 30px;
            font-family: Tahoma, sans-serif;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .admin-profile-wrapper:hover {
            background-color: #252e3c;
        }

        .admin-avatar-box {
            display: flex;
            align-items: center;
            margin-right: 10px;
            color: #45f3ff;
            font-size: 24px;
        }

        .admin-meta-info {
            display: flex;
            flex-direction: column;
            margin-right: 12px;
        }

        .admin-username {
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            line-height: 1.4;
        }

        .admin-role {
            margin-top: 2px;
            color: #85929e;
            font-size: 11px;
        }

        .dropdown-arrow {
            margin-left: 12px;
            color: #666666;
            font-size: 11px;
            transition: transform 0.2s, color 0.2s;
        }

        .admin-profile-wrapper:hover .dropdown-arrow {
            color: #ffffff;
        }

        /* Dropdown Menu */

        .admin-dropdown-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            z-index: 1000;
            width: 235px;
            padding: 8px;
            background-color: #171a21;
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 12px;
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.45);
            animation: dropdownFade 0.18s ease;
        }

        .admin-dropdown-menu[hidden] {
            display: none;
        }

        .dropdown-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            color: #ffffff;
        }

        .dropdown-header > i {
            color: #45f3ff;
            font-size: 25px;
        }

        .dropdown-header div {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 0;
        }

        .dropdown-header strong {
            overflow-wrap: anywhere;
            font-size: 13px;
        }

        .dropdown-header small {
            color: #85929e;
            font-size: 11px;
        }

        .dropdown-divider {
            height: 1px;
            margin: 5px 0;
            background-color: rgba(255, 255, 255, 0.08);
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px;
            color: #c5cbd3;
            background: transparent;
            border: none;
            border-radius: 7px;
            font-family: Tahoma, sans-serif;
            font-size: 12px;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s, color 0.2s;
        }

        .dropdown-item i {
            width: 18px;
            font-size: 14px;
            text-align: center;
        }

        .dropdown-item:hover {
            color: #45f3ff;
            background-color: #252e3c;
        }

        #adminLogoutForm {
            width: 100%;
            margin: 0;
        }

        .dropdown-item.logout-item:hover {
            color: #ff6b6b;
            background-color: rgba(231, 76, 60, 0.12);
        }

        /* Content */

        .content {
            padding: 30px;
        }

        /* Animation */

        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */

        @media (max-width: 768px) {
            .top-navbar {
                padding: 8px 12px;
            }

            .global-search-box input {
                width: 160px;
            }

            .global-search-box input:focus {
                width: 180px;
            }

            .admin-meta-info {
                display: none;
            }

            .navbar-right {
                gap: 10px;
            }

            .content {
                padding: 16px;
            }
        }
    </style>

    @stack('style')
</head>

<body>
    <aside class="sidebar">
        <div class="sidebar-brand">Admin</div>

        <ul class="sidebar-menu">
            <li class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
            </li>

            <li class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <a href="{{ route('admin.users') }}">
                    <i class="fas fa-users"></i>
                    User
                </a>
            </li>

            <li class="{{ request()->routeIs('admin.withdrawals.index') ? 'active' : '' }}">
                <a href="{{ route('admin.withdrawals.index') }}">
                    <i class="fas fa-exchange-alt"></i>
                    Withdrawals
                </a>
            </li>

            <li class="{{ request()->routeIs('admin.tasks.index') ? 'active' : '' }}">
                <a href="{{ route('admin.tasks.index') }}">
                    <i class="fas fa-exchange-alt"></i>
                    Tasks
                </a>
            </li>

            <li class="{{ request()->routeIs('admin.tasks.create') ? 'active' : '' }}">
                <a href="{{ route('admin.tasks.create') }}">
                    <i class="fas fa-gamepad"></i>
                    Add Task
                </a>
            </li>

            <li class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                <a href="{{ route('admin.settings.index') }}">
                    <i class="fas fa-cogs"></i>
                    Setting
                </a>
            </li>
        </ul>
    </aside>

    <div class="main-wrapper">
        <div class="top-navbar">
            <div class="navbar-left">
                <div class="global-search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input
                        type="text"
                        placeholder="Search anything..."
                        aria-label="Search"
                    >
                </div>
            </div>

            <div class="navbar-right">
                <div
                    class="notification-bell-container"
                    title="Notifications"
                >
                    <a
                        href="{{ route('admin.notifications') }}"
                        class="nav-tool-btn"
                        aria-label="Notifications"
                    >
                        <i class="fas fa-bell"></i>
                        <span class="bell-badge">3</span>
                    </a>
                </div>

                @php
                    $adminUser = auth()->user();
                    $adminName = $adminUser?->name ?: 'Administrator';

                    $adminRole = match ($adminUser?->role) {
                        'superadmin' => 'Super Admin',
                        'admin' => 'Administrator',
                        default => 'User',
                    };
                @endphp

                <div class="admin-dropdown">
                    <button
                        type="button"
                        class="admin-profile-wrapper"
                        id="adminDropdownBtn"
                        aria-expanded="false"
                        aria-controls="adminDropdownMenu"
                        aria-label="Open account menu"
                    >
                        <div class="admin-avatar-box">
                            <i class="fas fa-user-circle"></i>
                        </div>

                        <div class="admin-meta-info">
                            <span class="admin-username">
                                {{ $adminName }}
                            </span>

                            <span class="admin-role">
                                {{ $adminRole }}
                            </span>
                        </div>

                        <i
                            class="fas fa-chevron-down dropdown-arrow"
                            id="adminDropdownArrow"
                        ></i>
                    </button>

                    <div
                        class="admin-dropdown-menu"
                        id="adminDropdownMenu"
                        hidden
                    >
                        <div class="dropdown-header">
                            <i class="fas fa-user-shield"></i>

                            <div>
                                <strong>{{ $adminName }}</strong>
                                <small>{{ $adminRole }}</small>
                            </div>
                        </div>

                        <div class="dropdown-divider"></div>

                        <a
                            href="{{ route('admin.profile') }}"
                            class="dropdown-item"
                        >
                            <i class="fas fa-user"></i>
                            <span>My Profile</span>
                        </a>

                        <div class="dropdown-divider"></div>

                        <form
                            action="{{ route('logout') }}"
                            method="POST"
                            id="adminLogoutForm"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="dropdown-item logout-item"
                            >
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <main class="content">
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/jquery-4.0.0.min.js') }}"></script>

    @include('partials.notification-popup')

    @stack('script')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const button = document.getElementById('adminDropdownBtn');
            const menu = document.getElementById('adminDropdownMenu');
            const arrow = document.getElementById('adminDropdownArrow');

            if (!button || !menu || !arrow) {
                return;
            }

            function closeMenu() {
                menu.hidden = true;

                button.setAttribute('aria-expanded', 'false');
                arrow.style.transform = 'rotate(0deg)';
            }

            button.addEventListener('click', function (event) {
                event.stopPropagation();

                const isOpen = !menu.hidden;

                menu.hidden = isOpen;

                button.setAttribute(
                    'aria-expanded',
                    String(!isOpen)
                );

                arrow.style.transform = isOpen
                    ? 'rotate(0deg)'
                    : 'rotate(180deg)';
            });

            menu.addEventListener('click', function (event) {
                event.stopPropagation();
            });

            document.addEventListener('click', function () {
                closeMenu();
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeMenu();
                    button.focus();
                }
            });
        });
    </script>
</body>
</html>