<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | AirVisaMate Admin</title>
    <link rel="icon" href="{{ route('company.logo', absolute: false) }}">
    @vite('resources/js/app.js')
</head>
<body class="admin-body">
    <header class="admin-topbar">
        <div class="shell admin-header">
            <a class="brand" href="{{ route('admin.dashboard') }}">AirVisaMate<span class="brand-dot">.</span></a>
            <nav class="admin-nav" aria-label="Admin navigation">
                @can('manage-travel')
                    <div class="admin-nav-links">
                        <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard', 'admin.listings.*')) class="admin-current" @endif>Catalog</a>
                        <a href="{{ route('admin.destinations.index') }}" @if (request()->routeIs('admin.destinations.*')) class="admin-current" @endif>Destinations</a>
                        <a href="{{ route('admin.company') }}" @if (request()->routeIs('admin.company')) class="admin-current" aria-current="page" @endif>Company details</a>
                    </div>
                @endcan
                <div class="admin-nav-actions">
                    <a class="outline" href="{{ route('travel') }}">View site</a>
                    @can('manage-travel')
                        <form action="{{ route('admin.logout') }}" method="post">@csrf <button class="outline">Sign out</button></form>
                    @endcan
                </div>
            </nav>
        </div>
    </header>
    <main class="shell section admin-main">
        <h1>@yield('title')</h1>
        @if (session('status'))
            <p class="admin-notice" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="admin-notice error" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
