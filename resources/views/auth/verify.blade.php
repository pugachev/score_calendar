@extends('layouts.app')
@section('title', 'メールアドレスの確認')

@section('content')
<div class="stack">
    <header class="auth-head">
        <h1>メールの確認</h1>
        <p class="sub">{{ auth()->user()->email }} に送ったメールのボタンを押すと、使い始められます。</p>
    </header>

    <p class="hint">届かないときは、迷惑メールフォルダも見てください。アドレスを間違えたときは、アカウントを削除して登録し直せます。</p>

    <div class="actions">
        <form method="post" action="{{ route('verification.send') }}">
            @csrf
            <button class="primary">確認メールを送り直す</button>
        </form>
        <a class="quiet" href="{{ route('account') }}">アカウント</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="quiet">ログアウト</button>
        </form>
    </div>
</div>
@endsection
