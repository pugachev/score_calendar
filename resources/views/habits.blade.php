@extends('layouts.app')
@section('title', 'いつもの項目')

@php use App\Enums\RepeatType; @endphp

@section('content')
<div class="stack">
    <nav class="top-nav">
        <a href="{{ route('calendar') }}">‹ カレンダー</a>
        <a href="{{ route('today') }}">今日を書く</a>
    </nav>
    <header>
        <h1>いつもの項目</h1>
        <p class="sub">決めた日に、自動で並びます。</p>
    </header>

    <ul class="rows">
        @forelse ($habits as $habit)
            <li class="habit">
                <div class="habit-text">
                    <div>{{ $habit->title }}</div>
                    <div class="sub">{{ $habit->on_date ? $habit->on_date->isoFormat('M月D日').'だけ' : $habit->repeat_type->label() }}</div>
                </div>
                <span class="item-points">+{{ $habit->points }}</span>
                <form method="post" action="{{ route('habits.destroy', $habit->id) }}" data-live>
                    @csrf @method('delete')
                    <button class="remove" aria-label="{{ $habit->title }}を削除"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M4 4 L14 14 M14 4 L4 14"/></svg></button>
                </form>
            </li>
        @empty
            <li class="empty">まだありません。下から1つ足してみてください。</li>
        @endforelse
    </ul>

    <section>
        <h2>項目を増やす</h2>
        <form method="post" action="{{ route('habits.store') }}" data-live class="fields">
            @csrf
            <input class="input" id="new-habit" name="title" value="{{ old('title') }}" maxlength="100" placeholder="例：会社で同僚に挨拶する" aria-label="項目名" autocomplete="off" required>
            @error('title')<p class="error">{{ $message }}</p>@enderror
            <div class="segments" role="radiogroup" aria-label="いつ並べるか">
                @foreach (RepeatType::cases() as $type)
                    <label class="segment">
                        <input type="radio" name="repeat_type" value="{{ $type->value }}" id="repeat-{{ $type->value }}" @checked(old('repeat_type', RepeatType::Daily->value) === $type->value)>
                        <span>{{ $type->label() }}</span>
                    </label>
                @endforeach
            </div>
            <input class="input on-date" type="date" id="on-date" name="on_date" value="{{ old('on_date', $today) }}" min="{{ $today }}" aria-label="日付">
            @error('on_date')<p class="error">{{ $message }}</p>@enderror
            @include('_points', ['prefix' => 'habit'])
            <button class="primary">追加する</button>
        </form>
    </section>
</div>
@endsection
