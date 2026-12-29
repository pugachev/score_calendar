<?php

namespace App\Services;

use App\Models\Day;
use App\Models\Habit;
use App\Models\User;
use App\Models\Worry;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DiaryService
{
    /** いま書くべき日付。朝4時までは前の日になる */
    public function today(): CarbonImmutable
    {
        $local = CarbonImmutable::now(config('diary.timezone'))
            ->subHours(config('diary.day_starts_at'));

        return CarbonImmutable::parse($local->toDateString());
    }

    /**
     * その日の記録を開く。初めて開いたときだけ、いつもの項目をコピーする。
     * 書き忘れた過去の日も開ける。未来の日は開けない。
     */
    public function open(User $user, CarbonInterface $date): Day
    {
        $date = CarbonImmutable::parse($date->toDateString());

        if ($date->greaterThan($this->today())) {
            throw new InvalidArgumentException('未来の日は開けません。');
        }

        $find = fn () => $user->days()->where('date', $date->toDateString())->first();

        if ($day = $find()) {
            return $day->load('items', 'worries');
        }

        return DB::transaction(function () use ($user, $date, $find) {
            // 二重タップで同じ日が二つ作られないよう、ユーザー行で順番待ちさせる
            $locked = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($day = $find()) {
                return $day->load('items', 'worries');
            }

            $day = $user->days()->create([
                'date' => $date,
                'pass_score' => $locked->pass_score,
            ]);

            $user->habits()->orderBy('id')->get()
                ->filter(fn (Habit $habit) => $habit->appliesTo($date))
                ->each(fn (Habit $habit) => $this->copyToDay($habit, $day));

            return $day->load('items', 'worries');
        });
    }

    /**
     * いつもの項目を追加する。今日をもう開いていたら、今日の一覧にも足す。
     *
     * @param  array{title: string, points: int, repeat_type: \App\Enums\RepeatType|string, on_date?: mixed}  $attributes
     */
    public function addHabit(User $user, array $attributes): Habit
    {
        return DB::transaction(function () use ($user, $attributes) {
            User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $habit = $user->habits()->create($attributes);
            $today = $this->today();
            $day = $user->days()->where('date', $today->toDateString())->first();

            if ($day && $habit->appliesTo($today)) {
                $this->copyToDay($habit, $day);
            }

            return $habit;
        });
    }

    /** モヤモヤを流す。文章は行ごと削除し、流した数だけを残す */
    public function release(Worry $worry): void
    {
        DB::transaction(function () use ($worry) {
            // 二重タップされても、実際に削除できた1回だけを数える
            if (Worry::whereKey($worry->getKey())->delete() === 1) {
                Day::whereKey($worry->day_id)->increment('released_count');
            }
        });
    }

    private function copyToDay(Habit $habit, Day $day): void
    {
        $day->items()->create([
            'title' => $habit->title,
            'points' => $habit->points,
        ]);
    }
}
