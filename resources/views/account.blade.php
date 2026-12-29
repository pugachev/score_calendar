@extends('layouts.app')
@section('title', 'アカウント')

@section('content')
<div class="stack">
    <nav class="top-nav">
        <a href="{{ route('calendar') }}">‹ カレンダー</a>
    </nav>
    <header>
        <h1>アカウント</h1>
        <p class="sub">{{ $user->email }}</p>
    </header>

    <section>
        <h2>退会</h2>
        <p>退会すると、アカウントと、これまで書いた記録がすべて消えます。元には戻せません。</p>
        <p class="hint">バックアップには最長7日残り、そのあと自動で消えます。</p>
        <details class="leave" @if ($errors->any()) open @endif>
            <summary>退会の手続きへ進む</summary>
            <form method="post" action="{{ route('account.destroy') }}" class="fields">
                @csrf @method('delete')
                <label>確認のため、パスワードを入力してください
                    <input class="input" type="password" name="password" autocomplete="current-password" required>
                </label>
                @error('password')<p class="error">{{ $message }}</p>@enderror
                <button class="danger">退会して、すべて削除する</button>
            </form>
        </details>
    </section>

    @include('_legal-links')
</div>
@endsection
