<!DOCTYPE html>
<html lang="ja">
<head><meta charset="utf-8"></head>
<body style="margin: 0; padding: 24px; background: #ffffff; color: #1b2238; font-family: sans-serif; font-size: 16px; line-height: 1.7">
<div style="max-width: 480px; margin: 0 auto">
    <h1 style="margin: 0 0 16px; font-size: 21px">{{ $heading }}</h1>
    <p style="margin: 0 0 24px">{{ $lead }}</p>
    <p style="margin: 0 0 24px"><a href="{{ $url }}" style="display: inline-block; padding: 13px 28px; border-radius: 26px; background: #161c2f; color: #ffffff; font-weight: bold; text-decoration: none">{{ $button }}</a></p>
    <p style="margin: 0 0 24px; font-size: 14px; color: #4a5470">{{ $note }}</p>
    <p style="margin: 0; font-size: 13px; color: #4a5470; word-break: break-all">ボタンが押せないときは、このURLを開いてください。<br>{{ $url }}</p>
    <p style="margin: 24px 0 0; font-size: 13px; color: #4a5470">{{ config('diary.name') }}</p>
</div>
</body>
</html>
