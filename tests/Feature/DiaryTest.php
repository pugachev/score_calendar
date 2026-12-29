<?php

namespace Tests\Feature;

use App\Enums\RepeatType;
use App\Models\Day;
use App\Models\User;
use App\Models\Worry;
use App\Services\DiaryService;
use App\Services\MonthlyScore;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class DiaryTest extends TestCase
{
    use RefreshDatabase;

    private DiaryService $diary;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diary = app(DiaryService::class);
        $this->user = User::factory()->create();
        $this->nowInTokyo('2026-12-29 23:00');
    }

    private function nowInTokyo(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Asia/Tokyo'));
    }

    private function openOn(string $date): Day
    {
        return $this->diary->open($this->user, CarbonImmutable::parse($date));
    }

    public function test_朝4時までは前の日として扱う(): void
    {
        $this->nowInTokyo('2026-12-30 03:59');
        $this->assertSame('2026-12-29', $this->diary->today()->toDateString());

        $this->nowInTokyo('2026-12-30 04:00');
        $this->assertSame('2026-12-30', $this->diary->today()->toDateString());
    }

    public function test_12月25日の例は5点で合格になる(): void
    {
        $day = $this->openOn('2026-12-25');
        $day->items()->create(['title' => '◯◯◯でイイねをもらう', 'points' => 1]);
        $day->items()->create(['title' => 'カロリー1500kcalに抑える', 'points' => 2, 'is_checked' => true]);
        $this->assertFalse($day->fresh()->isPassed());

        $day->items()->create(['title' => '賞与が満額である', 'points' => 3, 'is_checked' => true]);
        $this->assertSame(5, $day->fresh()->score());
        $this->assertTrue($day->fresh()->isPassed());
    }

    public function test_いつもの項目は該当する日だけに並ぶ(): void
    {
        foreach ([['毎日', RepeatType::Daily, null], ['平日', RepeatType::Weekday, null],
            ['休日', RepeatType::Weekend, null], ['賞与', RepeatType::Date, '2026-12-25']] as [$title, $type, $on]) {
            $this->diary->addHabit($this->user, ['title' => $title, 'points' => 1, 'repeat_type' => $type, 'on_date' => $on]);
        }

        $this->assertSame(['毎日', '平日', '賞与'], $this->openOn('2026-12-25')->items->pluck('title')->all());
        $this->assertSame(['毎日', '休日'], $this->openOn('2026-12-26')->items->pluck('title')->all());
    }

    public function test_何度開いても項目は増えない(): void
    {
        $this->diary->addHabit($this->user, ['title' => '散歩', 'points' => 2, 'repeat_type' => 'daily']);

        $this->openOn('2026-12-29');
        $this->assertCount(1, $this->openOn('2026-12-29')->items);
        $this->assertDatabaseCount('days', 1);
    }

    public function test_今日を開いた後に足した項目は今日にも出る(): void
    {
        $this->openOn('2026-12-29');
        $this->diary->addHabit($this->user, ['title' => '散歩', 'points' => 2, 'repeat_type' => 'daily']);

        $this->assertCount(1, $this->openOn('2026-12-29')->items);
    }

    public function test_重みや合格点を後で変えても過去は変わらない(): void
    {
        $habit = $this->diary->addHabit($this->user, ['title' => '散歩', 'points' => 5, 'repeat_type' => 'daily']);
        $this->openOn('2026-12-28')->items()->update(['is_checked' => true]);

        $habit->update(['points' => 1]);
        $this->user->forceFill(['pass_score' => 10])->save();

        $day = $this->openOn('2026-12-28');
        $this->assertSame(5, $day->score());
        $this->assertTrue($day->isPassed());
        $this->assertSame(10, $this->openOn('2026-12-27')->pass_score);
    }

    public function test_未来の日は開けない(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->openOn('2026-12-30');
    }

    public function test_流すと文章が消え_得点は1日1点まで(): void
    {
        $day = $this->openOn('2026-12-29');
        $worries = collect(['会議で言いすぎた', '電車が遅れた'])->map(fn ($body) => $day->worries()->create(['body' => $body]));
        $this->assertSame(0, $day->fresh()->score());

        $worries->each(fn (Worry $worry) => $this->diary->release($worry));

        $this->assertDatabaseCount('worries', 0);
        $this->assertSame(2, $day->fresh()->released_count);
        $this->assertSame(1, $day->fresh()->score());
    }

    public function test_同じモヤモヤを二重に流しても1回と数える(): void
    {
        $day = $this->openOn('2026-12-29');
        $worry = $day->worries()->create(['body' => '電車が遅れた']);

        $this->diary->release($worry);
        $this->diary->release($worry);

        $this->assertSame(1, $day->fresh()->released_count);
    }

    public function test_書いた文章は暗号化されて保存される(): void
    {
        $day = $this->openOn('2026-12-29');
        $day->worries()->create(['body' => '秘密の話']);
        $day->items()->create(['title' => '内緒の項目', 'points' => 1]);

        $this->assertStringNotContainsString('秘密の話', DB::table('worries')->value('body'));
        $this->assertStringNotContainsString('内緒の項目', DB::table('day_items')->value('title'));
        $this->assertSame('秘密の話', Worry::first()->body);
    }

    public function test_月の集計は本人のその月だけを数える(): void
    {
        $other = User::factory()->create();
        foreach ([[$this->user, '2026-11-30', 5], [$this->user, '2026-12-01', 5], [$this->user, '2026-12-29', 3], [$other, '2026-12-01', 5]] as [$user, $date, $points]) {
            $this->diary->open($user, CarbonImmutable::parse($date))
                ->items()->create(['title' => 'x', 'points' => $points, 'is_checked' => true]);
        }

        $month = MonthlyScore::for($this->user, 2026, 12);

        $this->assertSame(['2026-12-01', '2026-12-29'], $month->days->keys()->all());
        $this->assertSame(1, $month->passedCount());
        $this->assertSame(8, $month->total());
    }

    public function test_退会すると記録もすべて消える(): void
    {
        $this->diary->addHabit($this->user, ['title' => '散歩', 'points' => 2, 'repeat_type' => 'daily']);
        $this->openOn('2026-12-29')->worries()->create(['body' => 'x']);

        $this->user->delete();

        foreach (['habits', 'days', 'day_items', 'worries'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
