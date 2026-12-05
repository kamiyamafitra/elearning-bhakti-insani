{{--
    Shared frame for the error pages. It must still render when the error came from the database or the
    session, so it never needs either: the school name falls back to the app name, and the one button goes to
    "/", which sends a signed-in user to their own dashboard and anyone else to the login page.
--}}
@php
    try {
        $schoolName = \App\Models\SchoolSetting::current()->fullName() ?: config('app.name');
    } catch (\Throwable) {
        $schoolName = config('app.name');
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') - E-Learning {{ $schoolName }}</title>
    @include('layouts._head-assets')
</head>
<body class="auth-page">
    <main class="error-card" aria-labelledby="error-title">
        <div class="error-card__icon" aria-hidden="true">
            <i class="bi @yield('icon', 'bi-exclamation-circle')"></i>
        </div>
        <div class="error-card__code">Kode @yield('code')</div>
        <h1 class="error-card__title" id="error-title">@yield('title')</h1>
        <p class="error-card__message">@yield('message')</p>
        <div class="error-card__actions">
            @yield('actions')
            <a href="{{ url('/') }}" class="btn btn-primary">
                <i class="bi bi-house-door me-1" aria-hidden="true"></i> Kembali ke Beranda
            </a>
        </div>
    </main>
    <p class="error-footer">E-Learning {{ $schoolName }}</p>
</body>
</html>
