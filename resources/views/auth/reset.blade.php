@extends('layouts.app')
@section('title', '新しいパスワード')

@section('content')
<div class="stack">
    <header class="auth-head">
        <h1>新しいパスワード</h1>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="fields">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label>メールアドレス
            <input class="input" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" required>
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label>新しいパスワード（8文字以上）
            <input class="input" type="password" name="password" autocomplete="new-password" minlength="8" required autofocus>
        </label>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label>新しいパスワード（確認）
            <input class="input" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        </label>
        <button class="primary">パスワードを変更する</button>
    </form>

    <a class="quiet" href="{{ route('password.request') }}">メールを送り直す</a>
</div>
@endsection
