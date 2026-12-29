{{-- 重みの選択。$prefix は id の重複を避けるための接頭辞 --}}
<div class="segments" role="radiogroup" aria-label="重み">
    @foreach (config('diary.points') as $point)
        <label class="segment">
            <input type="radio" name="points" value="{{ $point }}" id="{{ $prefix }}-points-{{ $point }}" @checked((int) old('points', 1) === $point)>
            <span>+{{ $point }}</span>
        </label>
    @endforeach
</div>
