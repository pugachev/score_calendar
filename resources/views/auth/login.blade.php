@extends('layouts.app')
@section('title', 'ログイン')

@section('content')
<div class="stack">
    <header class="auth-head">
        <h1>{{ config('diary.name') }}</h1>
        <p class="sub">寝る前に書いて、流して、おしまい。</p>
    </header>

    <form method="post" action="{{ route('login') }}" class="fields">
        @csrf
        <label>メールアドレス
            <input class="input" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label>パスワード
            <input class="input" type="password" name="password" autocomplete="current-password" required>
        </label>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label class="check-line">
            <input type="checkbox" name="remember" value="1" checked>
            ログインしたままにする
        </label>
        <button class="primary">ログイン</button>
    </form>

    <div class="actions">
        @if (config('diary.registration_open'))
            <a class="quiet" href="{{ route('register') }}">はじめての方はこちら</a>
        @endif
        <a class="quiet" href="{{ route('password.request') }}">パスワードを忘れたとき</a>
    </div>
    @include('_legal-links')
</div>
@endsection
