@extends('layouts.app')
@section('title', $day->date->isoFormat('M月D日'))

@php
    $date = $day->date->toDateString();
    $passed = $day->isPassed();
@endphp

@section('content')
<div class="stack">
    <nav class="top-nav">
        <a href="{{ route('calendar', $day->date->format('Y-m')) }}">‹ カレンダー</a>
        <a href="{{ route('habits.index') }}">いつもの項目</a>
    </nav>

    <header class="day-head">
        <div>
            <h1>{{ $day->date->locale('ja')->isoFormat('M月D日 ddd') }}</h1>
            <p class="sub">{{ $passed ? 'いい日でした。' : 'おつかれさまでした。' }}</p>
        </div>
        <div @class(['score', 'is-passed' => $passed]) role="status">
            <svg viewBox="0 0 116 116" aria-hidden="true"><path d="M72 8 C38 0 8 24 8 58 C8 90 32 109 60 108 C90 107 109 84 107 55 C105 30 86 10 58 9"/></svg>
            <span class="score-number">{{ $day->score() }}<small>点</small></span>
            <span class="score-label">{{ $passed ? '合格' : $day->pass_score.'点で合格' }}</span>
        </div>
    </header>

    <section>
        <h2>あったこと</h2>
        <ul class="rows">
            @foreach ($day->items as $item)
                <li @class(['is-checked' => $item->is_checked])>
                    <form method="post" action="{{ route('items.update', $item->id) }}" data-live class="item-check">
                        @csrf @method('patch')
                        <input type="hidden" name="is_checked" value="0">
                        <label>
                            <input type="checkbox" name="is_checked" value="1" id="item-{{ $item->id }}" @checked($item->is_checked) data-submit-on-change>
                            <span class="item-title">{{ $item->title }}</span>
                            <span class="item-points">+{{ $item->points }}</span>
                        </label>
                        <noscript><button class="secondary">保存</button></noscript>
                    </form>
                    <form method="post" action="{{ route('items.destroy', $item->id) }}" data-live>
                        @csrf @method('delete')
                        <button class="remove" aria-label="{{ $item->title }}を削除"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M4 4 L14 14 M14 4 L4 14"/></svg></button>
                    </form>
                </li>
            @endforeach
        </ul>

        <form method="post" action="{{ route('items.store', $date) }}" data-live class="add-item">
            @csrf
            <input class="input" id="new-item" name="title" value="{{ old('title') }}" maxlength="100" placeholder="ほかに良かったことは？" aria-label="今日あったこと" autocomplete="off" required>
            @error('title')<p class="error">{{ $message }}</p>@enderror
            @error('points')<p class="error">{{ $message }}</p>@enderror
            <div class="add-line">
                @include('_points', ['prefix' => 'item'])
                <button class="secondary">追加</button>
            </div>
        </form>
    </section>

    <section>
        <h2>モヤモヤしたこと</h2>
        @if ($day->released_count > 0)
            <p class="released">{{ $day->released_count }}つ流しました <strong>+{{ min($day->released_count, $releaseMax) }}</strong></p>
        @endif
        @foreach ($day->worries as $worry)
            <form method="post" action="{{ route('worries.release', $worry->id) }}" data-live="flow" class="worry">
                @csrf
                <p>{{ $worry->body }}</p>
                <button class="flow">流す</button>
            </form>
        @endforeach
        <form method="post" action="{{ route('worries.store', $date) }}" data-live class="add-worry">
            @csrf
            <textarea class="input" id="new-worry" name="body" rows="2" maxlength="1000" placeholder="ここに吐き出す" aria-label="モヤモヤしたこと" required>{{ old('body') }}</textarea>
            <button class="secondary">書く</button>
        </form>
        @error('body')<p class="error">{{ $message }}</p>@enderror
        <p class="hint">「流す」を押すと、文章は消えて戻せません。</p>
    </section>

    <a class="primary" href="{{ route('calendar', $day->date->format('Y-m')) }}">{{ $isToday ? '今日はここまで。おやすみ' : 'カレンダーへ戻る' }}</a>
</div>
@endsection
