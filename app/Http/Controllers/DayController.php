<?php

namespace App\Http\Controllers;

use App\Services\DiaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DayController extends Controller
{
    public function __construct(private readonly DiaryService $diary) {}

    public function today(): RedirectResponse
    {
        return redirect()->route('days.show', $this->diary->today()->toDateString());
    }

    public function show(Request $request, string $date): View
    {
        return view('day', [
            'day' => $this->openDay($request, $this->diary, $date),
            'isToday' => $date === $this->diary->today()->toDateString(),
            'releaseMax' => config('diary.release_max_points'),
        ]);
    }
}
