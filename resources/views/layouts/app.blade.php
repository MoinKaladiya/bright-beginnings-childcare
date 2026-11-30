<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | Bright Beginnings Childcare</title>
    <link rel="icon" href="{{ asset('sun.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>

<body>
    <a href="#mainContent" class="skipLink">Skip to content</a>
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Main navigation">
        <div class="offcanvas-header">
            <span class="text-white fw-bold">Menu</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                data-bs-target="#sidebar" aria-label="Close menu"></button>
        </div>
        <div class="sidebarInner">
            <a href="{{ route('dashboard') }}" class="brand"><img src="{{ asset('sun.svg') }}" alt=""
                    width="40" height="40"><span>Bright Beginnings<small>CHILDCARE</small></span></a>
            <p class="sidebarLabel">CENTRE MANAGEMENT</p>
            <nav class="nav flex-column gap-1">
                @foreach (['dashboard' => ['Dashboard', 'grid'], 'children.index' => ['Children', 'people'], 'groups.index' => ['Groups', 'layers'], 'attendance.index' => ['Daily Attendance', 'check'], 'attendance.history' => ['Attendance History', 'clock'], 'holidays.index' => ['Holidays', 'sun'], 'reports.index' => ['Monthly Reports', 'report'], 'staff.index' => ['Manage Staff', 'people'], 'password.edit' => ['Change Password', 'lock']] as $routeName => $item)
                    @continue(!auth()->user()->isHeadAdmin() && in_array($routeName, ['groups.index', 'holidays.index', 'staff.index']))
                    @php
                        $active = request()->routeIs($routeName) || ($routeName === 'staff.index' && request()->routeIs('staff.*'));
                        if ($routeName === 'children.index') {
                            $active = request()->routeIs('children.*');
                        }
                        if ($routeName === 'groups.index') {
                            $active = request()->routeIs('groups.*');
                        }
                    @endphp
                    <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ route($routeName) }}"
                        @if ($active) aria-current="page" @endif><x-icon
                            :name="$item[1]" />{{ $item[0] }}</a>
                @endforeach
            </nav>
            <div class="sidebarBottom"><span class="small">A little care. A brighter tomorrow.</span>
                <div class="adminAccount"><span class="avatar">A</span>
                    <div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->isHeadAdmin() ? 'Head Admin' : 'Staff Admin' }}</small></div>
                </div>
                <form action="{{ route('logout') }}" method="post">@csrf<button class="logoutButton"
                        type="submit"><x-icon name="logout" />Log out</button></form>
            </div>
        </div>
    </aside>
    <div class="appMain">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3"><button class="btn btn-outline-secondary d-lg-none"
                    type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Open menu"><x-icon
                        name="menu" /></button><span>Little Steps, Bright Futures.</span></div><span
                class="topbarDate">{{ today()->format('D, d M Y') }}</span>
        </header>
        <main id="mainContent" class="mainContent">
            <div class="pageHeading">
                <div>
                    <p class="eyebrow">BRIGHT BEGINNINGS CHILDCARE</p>
                    <h1>@yield('title', 'Dashboard')</h1>
                    <p class="pageSubtitle">@yield('subtitle')</p>
                </div>
                <div class="pageActions">@yield('actions')</div>
            </div>
            @include('partials.messages')
            @yield('content')
        </main>
        <footer class="appFooter">Bright Beginnings Childcare <span>Monday–Friday · A place to grow</span></footer>
    </div>
</body>

</html>

