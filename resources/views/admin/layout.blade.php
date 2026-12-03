<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Administration') · RCFBC</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <style>:root { --accent: {{ \App\Support\Theme::primary() }}; }</style>
</head>
<body>
    <header class="topbar">
        <strong>Administration</strong>
        @auth
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="link">Se déconnecter</button>
            </form>
        @endauth
    </header>

    <main class="container">
        @if (session('status'))
            <p class="notice">{{ session('status') }}</p>
        @endif

        @yield('content')
    </main>
</body>
</html>
