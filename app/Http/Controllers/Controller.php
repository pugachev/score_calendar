<?php

namespace App\Http\Controllers;

use App\Models\Day;
use App\Services\DiaryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

abstract class Controller
{
    /** URL の日付から、ログイン中の本人の記録を開く。存在しない日付と未来の日は 404 */
    protected function openDay(Request $request, DiaryService $diary, string $date): Day
    {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        abort_unless(checkdate($month, $day, $year), 404);

        $date = CarbonImmutable::parse($date);
        abort_if($date->greaterThan($diary->today()), 404);

        return $diary->open($request->user(), $date);
    }
}
