<?php

namespace App\Http\Controllers;

use App\Models\DayItem;
use App\Services\DiaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DayItemController extends Controller
{
    public function store(Request $request, DiaryService $diary, string $date): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'points' => ['required', 'integer', Rule::in(config('diary.points'))],
        ]);

        // その場で書くのは「あったこと」なので、最初からチェック済みにする
        $this->openDay($request, $diary, $date)->items()->create([...$validated, 'is_checked' => true]);

        return redirect()->route('days.show', $date);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate(['is_checked' => ['required', 'boolean']]);

        $item = $this->findOwn($request, $id);
        $item->update($validated);

        return $this->backToDay($item);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $item = $this->findOwn($request, $id);
        $item->delete();

        return $this->backToDay($item);
    }

    private function findOwn(Request $request, int $id): DayItem
    {
        return DayItem::whereRelation('day', 'user_id', $request->user()->id)->with('day')->findOrFail($id);
    }

    private function backToDay(DayItem $item): RedirectResponse
    {
        return redirect()->route('days.show', $item->day->date->toDateString(), 303);
    }
}
