<?php

namespace App\Http\Controllers;

use App\Enums\RepeatType;
use App\Services\DiaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HabitController extends Controller
{
    public function __construct(private readonly DiaryService $diary) {}

    public function index(Request $request): View
    {
        $today = $this->diary->today()->toDateString();

        return view('habits', [
            // 日付指定で、もう過ぎたものは出さない
            'habits' => $request->user()->habits()
                ->where(fn ($query) => $query->whereNull('on_date')->orWhere('on_date', '>=', $today))
                ->orderBy('id')->get(),
            'today' => $today,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'points' => ['required', 'integer', Rule::in(config('diary.points'))],
            'repeat_type' => ['required', Rule::enum(RepeatType::class)],
            'on_date' => [
                'exclude_unless:repeat_type,'.RepeatType::Date->value,
                'required', 'date_format:Y-m-d', 'after_or_equal:'.$this->diary->today()->toDateString(),
            ],
        ]);

        $this->diary->addHabit($request->user(), $validated);

        return redirect()->route('habits.index');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $request->user()->habits()->findOrFail($id)->delete();

        return redirect()->route('habits.index', status: 303);
    }
}
