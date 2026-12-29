@extends('layouts.app')
@section('title', '新規登録')

@section('content')
<div class="stack">
    <header class="auth-head">
        <h1>新規登録</h1>
        <p class="sub">書いた内容は、ほかの利用者には見えません。</p>
    </header>

    <form method="post" action="{{ route('register') }}" class="fields">
        @csrf
        <label>メールアドレス
            <input class="input" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </label>
        @error('email')<p class="error">{{ $message }}</p>@enderror
        <label>パスワード（8文字以上）
            <input class="input" type="password" name="password" autocomplete="new-password" minlength="8" required>
        </label>
        @error('password')<p class="error">{{ $message }}</p>@enderror
        <label>パスワード（確認）
            <input class="input" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
        </label>
        <label class="check-line">
            <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
            <span><a class="link" href="{{ route('terms') }}" target="_blank">利用規約</a>と<a class="link" href="{{ route('privacy') }}" target="_blank">プライバシーポリシー</a>に同意する</span>
        </label>
        @error('terms')<p class="error">{{ $message }}</p>@enderror
        <button class="primary">登録してはじめる</button>
    </form>

    <a class="quiet" href="{{ route('login') }}">登録済みの方はログイン</a>
</div>
@endsection
