<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#161c2f">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('diary.name') }}</title>
    @php $description = '良かったことに点をつけて、モヤモヤは書いて流す。合計5点で、その日は合格。寝る前に今日を閉じるWebサービスです。'; @endphp
    <meta name="description" content="{{ $description }}">
    {{-- URLを共有したときのカード。個人の内容を含めないよう、全ページ同じ文にする --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('diary.name') }}">
    <meta property="og:title" content="{{ config('diary.name') }} | 寝る前に書いて、流して、おしまい。">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ config('app.url') }}">
    <meta property="og:image" content="{{ asset('ogp.png') }}?v=1">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="ja_JP">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="apple-mobile-web-app-title" content="{{ config('diary.name') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=1" sizes="48x48">
    <link rel="icon" href="{{ asset('icon-192.png') }}?v=1" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=1">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/diary.css') }}?v={{ filemtime(public_path('css/diary.css')) }}">
    <script src="{{ asset('js/diary.js') }}?v={{ filemtime(public_path('js/diary.js')) }}" defer></script>
</head>
<body>
    <p id="notice" class="notice" role="alert" hidden></p>
    <main id="screen">
        @if (session('status'))
            <p class="flash" role="status">{{ session('status') }}</p>
        @endif
        @if (session('problem'))
            <p class="flash is-problem" role="alert">{{ session('problem') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
