<?php

namespace App\Http\Controllers;

use App\Models\Worry;
use App\Services\DiaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorryController extends Controller
{
    public function __construct(private readonly DiaryService $diary) {}

    public function store(Request $request, string $date): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $this->openDay($request, $this->diary, $date)->worries()->create($validated);

        return redirect()->route('days.show', $date);
    }

    public function release(Request $request, int $id): RedirectResponse
    {
        $worry = Worry::whereRelation('day', 'user_id', $request->user()->id)->with('day')->find($id);

        // 二重タップの2回目はもう消えているので、そのまま画面へ戻す
        if (! $worry) {
            return redirect()->back(fallback: route('today'));
        }

        $this->diary->release($worry);

        return redirect()->route('days.show', $worry->day->date->toDateString());
    }
}
