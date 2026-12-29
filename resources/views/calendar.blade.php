@extends('layouts.app')
@section('title', $first->isoFormat('YYYY年M月'))

@section('content')
<div class="stack">
    <header class="month-head">
        <h1>{{ $first->month }}月 <small>{{ $first->year }}</small></h1>
        <p class="sub">合格 <strong>{{ $score->passedCount() }}</strong> 日</p>
    </header>

    <nav class="top-nav" aria-label="月の移動">
        <a href="{{ route('calendar', $first->subMonth()->format('Y-m')) }}">‹ {{ $first->subMonth()->month }}月</a>
        @if ($hasNext)
            <a href="{{ route('calendar', $first->addMonth()->format('Y-m')) }}">{{ $first->addMonth()->month }}月 ›</a>
        @endif
    </nav>

    <div class="calendar">
        @foreach (['日', '月', '火', '水', '木', '金', '土'] as $name)
            <div class="weekday">{{ $name }}</div>
        @endforeach
        @for ($blank = 0; $blank < $first->dayOfWeek; $blank++)
            <div></div>
        @endfor
        @for ($n = 1; $n <= $first->daysInMonth; $n++)
            @php
                $date = $first->day($n);
                $record = $score->days->get($date->toDateString());
                $passed = $record['passed'] ?? false;
                $points = $record['score'] ?? 0;
            @endphp
            @if ($date->greaterThan($today))
                <span class="cell is-future">{{ $n }}</span>
            @else
                <a @class(['cell', 'is-today' => $date->equalTo($today)])
                   href="{{ route('days.show', $date->toDateString()) }}"
                   aria-label="{{ $first->month }}月{{ $n }}日 {{ $passed ? $points.'点 合格' : ($points > 0 ? $points.'点' : '記録なし') }}">
                    @if ($passed)
                        <svg viewBox="0 0 116 116" aria-hidden="true"><path d="M72 8 C38 0 8 24 8 58 C8 90 32 109 60 108 C90 107 109 84 107 55 C105 30 86 10 58 9"/></svg>
                    @elseif ($points > 0)
                        <i class="dot" aria-hidden="true"></i>
                    @endif
                    <span>{{ $n }}</span>
                </a>
            @endif
        @endfor
    </div>

    <p class="legend"><span><i class="ring"></i>合格した日</span><span><i class="dot"></i>書いた日</span></p>

    <div class="actions">
        <a class="primary" href="{{ route('today') }}">今夜のぶんを書く</a>
        <a class="quiet" href="{{ route('habits.index') }}">いつもの項目を編集</a>
        <a class="quiet" href="{{ route('account') }}">アカウント</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="quiet">ログアウト</button>
        </form>
    </div>
</div>
@endsection
