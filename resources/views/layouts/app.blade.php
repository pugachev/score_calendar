<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#161c2f">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('diary.name') }}</title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/diary.css') }}?v={{ filemtime(public_path('css/diary.css')) }}">
    <script src="{{ asset('js/diary.js') }}?v={{ filemtime(public_path('js/diary.js')) }}" defer></script>
</head>
<body>
    <p id="notice" class="notice" role="alert" hidden></p>
    <main id="screen">
        @yield('content')
    </main>
</body>
</html>
