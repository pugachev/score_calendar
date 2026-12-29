<?php

namespace App\Services;

use App\Models\Day;
use App\Models\User;
use Illuminate\Support\Collection;

/** カレンダーと月次メールで共通に使う、1か月分の集計 */
final class MonthlyScore
{
    /** @param Collection<string, array{score: int, passed: bool}> $days キーは Y-m-d */
    private function __construct(public readonly Collection $days) {}

    public static function for(User $user, int $year, int $month): self
    {
        $first = sprintf('%04d-%02d-01', $year, $month);

        $days = $user->days()
            ->whereBetween('date', [$first, date('Y-m-t', strtotime($first))])
            // 点数の計算に要る列だけ読む（項目名は復号しない）
            ->with('items:id,day_id,points,is_checked')
            ->orderBy('date')
            ->get()
            ->mapWithKeys(fn (Day $day) => [
                $day->date->toDateString() => ['score' => $day->score(), 'passed' => $day->isPassed()],
            ]);

        return new self($days->toBase());
    }

    public function passedCount(): int
    {
        return $this->days->where('passed', true)->count();
    }

    public function total(): int
    {
        return (int) $this->days->sum('score');
    }
}
