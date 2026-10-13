<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        
        body {
            background-color: #121212; 
            display: flex; 
            flex-direction: row; /* چیدمان درست راست به چپ در حالت RTL */
            height: 100vh; 
            overflow: hidden;
        }

        .sidebar {
            width: 200px;
            background-color: #0b0c10;
            color: #fff;
            display: flex;
            flex-direction: column; 
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-brand {
            padding: 14px;
            text-align: center;
            background-color: #0b0c10;
            font-size: 20px;
            font-weight: bold;
        }

        .sidebar-menu {
            list-style: none; 
            padding: 10px 0;
            flex: 1;
        }

        .sidebar-menu li a {
            display: block;
            padding: 15px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: 0.3s;
        }

        .sidebar-menu li a:hover, .sidebar-menu li.active a {
            background-color: #3a3939;
            color: #fff;
        }

        .sidebar-menu li a i {
            margin-left: 10px;
            width: 20px;
            text-align: center;
        }

        .main-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            color: #fff;
        }

        /* Top navbar style */
        .top-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #0b0c10;
            padding: 8.8px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            min-height: 60px;
            box-sizing: border-box;
            direction: ltr;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        .navbar-left {
            display: flex;
            align-items: center;
        }
        .global-search-box {
            position: relative;
            display; flex;
            align-items: center;
        }
        .global-search-box .search-icon {
            position: absolute;
            left: 12px;
            color: #666;
            font-size: 14px;
        }
        .global-search-box input {
            background-color: #1f2833;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 8px 16px 8px 36px;
            color: #ffffff;
            font-size: 13px;
            width: 260px;
            outline: none;
            transition: all 0.3s ease;
        }
        .global-search-box input:focus {
            width: 320px;
            border-color: #45f3ff;
            box-shadow: 0 0 8px rgba(69, 243, 255, 0.2);
        }
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .nav-tool-btn {
            background: none;
            border: none;
            color: #c5a880;
            font-size: 18px;
            cursor: pointer;
            padding: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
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
            background-color: #e74c3c;
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            padding: 2px 5px;
            border-radius: 10px;
            line-height: 1;
        }
        .admin-profile-wrapper {
            display: flex;
            align-items: center;
            background-color: #1f2833;
            padding: 6px 14px;
            border-radius: 30px;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.05);
            transition: background-color 0.2s ease;
        }
        .admin-profile-wrapper:hover {
            background-color: #252e3c;
        }
        .admin-avatar-box {
            font-size: 24px;
            color: #45f3ff;
            display: flex;
            align-items: center;
            margin-right: 10px;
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
            line-height: 1.2;
        }
        .admin-role {
            color: #85929e;
            font-size: 11px;
            margin-top: 2px;
        }
        .dropdown-arrow {
            color: #666;
            font-size: 11px;
            transition: color 0.2s;
        }
        .admin-profile-wrapper:hover .dropdown-arrow {
            color: #ffffff;
        }
        @media(max-width: 768px) {
            .global-search-box input {
                width: 160px;
            }
            .global-search-box input:focus {
                width: 180px;
            }
            .admin-meta-info {
                display: none;
            }
        }

        .content {
            padding: 30px;
        }
        .admin-dropdown {
    position: relative;
}

.admin-profile-wrapper {
    font-family: Tahoma, sans-serif;
    text-align: left;
}

.admin-profile-wrapper .dropdown-arrow {
    margin-left: 12px;
}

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
    font-size: 25px;
    color: #45f3ff;
}

.dropdown-header div {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.dropdown-header strong {
    font-size: 13px;
}

.dropdown-header small {
    font-size: 11px;
    color: #85929e;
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

    border: none;
    border-radius: 7px;

    background: transparent;
    color: #c5cbd3;

    font-family: Tahoma, sans-serif;
    font-size: 12px;
    text-align: left;

    cursor: pointer;

    transition:
        background 0.2s ease,
        color 0.2s ease;
}

.dropdown-item i {
    width: 18px;

    font-size: 14px;
    text-align: center;
}

.dropdown-item:hover {
    background-color: #252e3c;
    color: #45f3ff;
}

.dropdown-item.logout-item:hover {
    background-color: rgba(231, 76, 60, 0.12);
    color: #ff6b6b;
}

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


    </style>
    @stack('style')
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-brand">Admin</div>
        <ul class="sidebar-menu">
            <li class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}"><i class="fas fa-tachometer-alt"></i>  Dashboard </a>
            </li>
            <li class="{{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <a href="{{ route('admin.users') }}"><i class="fas fa-users"></i>  User </a>
            </li>
            <li class="{{ request()->routeIs('admin.withdrawals.index') ? 'active' : ''}}">
                <a href="{{ route('admin.withdrawals.index') }}"><i class="fas fa-exchange-alt"></i>  Withdrawals</a>
            </li>
            <li class="{{ request()->routeIs('admin.tasks.index') ? 'active' : ''}}">
                <a href="{{ route('admin.tasks.index') }}"><i class="fas fa-exchange-alt"></i> Tasks</a>
            </li>
            <li class="{{ request()->routeIs('admin.tasks.create') ? 'active' : '' }}">
                <a href="{{ route('admin.tasks.create')}}"><i class="fas fa-gamepad"></i>  Add Task</a>
            </li>
            {{-- <li><a href="#"><i class="fas fa-gamepad"></i> درخواست‌های واریز</a></li> --}}
            <li class="{{ request()->routeIs('admin.settings') ? 'active' : '' }}">
                <a href="{{ route('admin.settings.index') }}"><i class="fas fa-cogs"></i> Setting</a>
            </li>
        </ul>
    </aside>

    <div class="main-wrapper">
        <div class="top-navbar">
            <div class="navbar-left">
                <div class="global-search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search anything...">
                </div>
            </div>
            <div class="navbar-right">
                
                <div class="notification-bell-container" title="Notifications">
                    <a href="{{ route('admin.notifications') }}" type="button" class="nav-tool-btn">
                        <i class="fas fa-bell"></i>
                        <span class="bell-badge">3</span>
                    </a>
                </div>

                <div class="admin-dropdown"><button type="button"
        class="admin-profile-wrapper"
        id="adminDropdownBtn"
        aria-expanded="false"
        aria-controls="adminDropdownMenu">

    <div class="admin-avatar-box">
        <i class="fas fa-user-circle"></i>
    </div>

    <div class="admin-meta-info">
        <span class="admin-username">Super Admin</span>
        <span class="admin-role">Administrator</span>
    </div>

    <i class="fas fa-chevron-down dropdown-arrow"
       id="adminDropdownArrow"></i>
</button>

<div class="admin-dropdown-menu" id="adminDropdownMenu" hidden>

    <div class="dropdown-header">
        <i class="fas fa-user-shield"></i>
        <div>
            <strong>Super Admin</strong>
            <small>Administrator</small>
        </div>
    </div>

    <div class="dropdown-divider"></div>

    <button type="button" class="dropdown-item">
        <i class="fas fa-user"></i>
        <span>My Profile</span>
    </button>

    <button type="button" class="dropdown-item">
        <i class="fas fa-cog"></i>
        <span>Account Settings</span>
    </button>

    <div class="dropdown-divider"></div>

    <form action="{{ route('logout') }}" method="POST" id="adminLogoutForm">
    @csrf

    <button type="submit" class="dropdown-item logout-item">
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

    {{-- @stack('admin_scripts') --}}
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

            button.setAttribute('aria-expanded', String(!isOpen));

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
