<?php

return [
    // 画面に出すサービス名（仮）
    'name' => env('DIARY_NAME', '点数カレンダー'),

    // 利用規約とプライバシーポリシーに載せる運営者名と連絡先
    'operator' => env('DIARY_OPERATOR'),
    'contact' => env('DIARY_CONTACT'),

    // 新規登録を受け付けるか
    'registration_open' => (bool) env('DIARY_REGISTRATION', true),

    // 日付の区切りを判定するタイムゾーン（アプリ全体の timezone とは別に持つ）
    'timezone' => env('DIARY_TIMEZONE', 'Asia/Tokyo'),

    // この時刻までは「前の日」として扱う（4 = 朝4時に日付が変わる）
    'day_starts_at' => (int) env('DIARY_DAY_STARTS_AT', 4),

    // 項目に付けられる重み
    'points' => [1, 2, 3, 5],

    // 「流す」で入る得点の1日あたりの上限
    'release_max_points' => 1,
];
