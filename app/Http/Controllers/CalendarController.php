<?php

namespace App\Http\Controllers;

use App\Services\DiaryService;
use App\Services\MonthlyScore;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function show(Request $request, DiaryService $diary, ?string $month = null): View
    {
        $today = $diary->today();
        $first = $month ? CarbonImmutable::parse($month.'-01') : $today->startOfMonth();
        abort_if($first->greaterThan($today), 404);

        return view('calendar', [
            'first' => $first,
            'today' => $today,
            'score' => MonthlyScore::for($request->user(), $first->year, $first->month),
            'hasNext' => $first->addMonth()->lessThanOrEqualTo($today),
        ]);
    }
}
