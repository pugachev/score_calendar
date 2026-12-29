@extends('layouts.app')
@section('title', 'パスワードの再設定')

@section('content')
<div class="stack">
    <header class="auth-head">
        <h1>パスワードの再設定</h1>
        <p class="sub">登録したメールアドレスに、再設定用のリンクを送ります。</p>
    </header>

    <form method="post" action="{{ route('password.email') }}" class="fields">
        @csrf
        <label>メールアドレス
            <input class="input" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <button class="primary">メールを送る</button>
    </form>

    <a class="quiet" href="{{ route('login') }}">ログインに戻る</a>
</div>
@endsection
