<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FlipPlay') · FlipPlay</title>
    <link rel="stylesheet" href="{{ asset('css/flipplay.css') }}">
</head>
<body>
    <header class="site-header">
        <a class="wordmark" href="{{ route('catalog.index') }}">flip<span>play</span></a>
        <nav class="nav-links" aria-label="Navigasi utama">
            <a href="{{ route('catalog.index') }}">Jelajahi</a>
            @auth
                <a href="{{ route('shelf.index') }}">Rak Saya</a>
                @if (auth()->user()->isCreator())
                    <a href="{{ route('creator.index') }}">Studio</a>
                @endif
                <form method="POST" action="{{ route('account.logout') }}">
                    @csrf
                    <button class="nav-button" type="submit">Keluar</button>
                </form>
            @else
                <a href="{{ route('account.login') }}">Masuk</a>
                <a class="nav-join" href="{{ route('account.register') }}">Buat akun</a>
            @endauth
        </nav>
    </header>

    <main class="page-shell">
        @if (session('status'))
            <p class="notice" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>

    <footer class="site-footer">
        <span>FlipPlay / cerita untuk ditonton, dibaca, dan disimpan.</span>
        <a href="{{ url('/api/v1/media') }}">API katalog</a>
    </footer>
</body>
</html>
