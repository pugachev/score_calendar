<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DiaryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreenTest extends TestCase
{
    use RefreshDatabase;

    private const TODAY = '/days/2026-12-29';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('ja');
        $this->travelTo(CarbonImmutable::parse('2026-12-29 23:00', 'Asia/Tokyo'));
        $this->user = User::factory()->create(['email' => 'me@example.com']);
    }

    public function test_登録するとログインして今日の画面へ進む(): void
    {
        $this->post('/register', [
            'email' => 'new@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass', 'terms' => '1',
        ])->assertRedirect('/email/verify');

        $this->assertAuthenticated();
        User::firstWhere('email', 'new@example.com')->markEmailAsVerified();
        auth()->user()->refresh();
        $this->get('/')->assertRedirect(self::TODAY);
        $this->get(self::TODAY)->assertOk()->assertSee('12月29日 火');
    }

    public function test_登録済みのメールアドレスでは登録できない(): void
    {
        $this->post('/register', [
            'email' => 'me@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertSessionHasErrors(['email' => 'このメールアドレスはもう登録されています。']);
    }

    public function test_ログインとログアウトができる(): void
    {
        $this->post('/login', ['email' => 'me@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_ログインに5回失敗すると正しいパスワードでも待たされる(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'me@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => 'me@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_ログインしていないと何も見られない(): void
    {
        foreach (['/', self::TODAY, '/calendar', '/habits'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_項目を書いてチェックを外し_削除できる(): void
    {
        $this->actingAs($this->user)
            ->post(self::TODAY.'/items', ['title' => '近所の方と挨拶できた', 'points' => 1])->assertRedirect(self::TODAY);
        $day = app(DiaryService::class)->open($this->user, CarbonImmutable::parse('2026-12-29'));
        $item = $day->items->sole();
        $this->assertSame(1, $day->score());

        $this->patch("/items/{$item->id}", ['is_checked' => '0'])->assertRedirect(self::TODAY);
        $this->assertSame(0, $day->fresh()->score());

        $this->delete("/items/{$item->id}")->assertRedirect(self::TODAY);
        $this->assertDatabaseCount('day_items', 0);
    }

    public function test_決めた重み以外は受け付けない(): void
    {
        $this->actingAs($this->user)
            ->post(self::TODAY.'/items', ['title' => 'x', 'points' => 100])->assertSessionHasErrors('points');
    }

    public function test_モヤモヤを書いて流すと画面からも消える(): void
    {
        $this->actingAs($this->user)->post(self::TODAY.'/worries', ['body' => '会議で言いすぎた']);
        $this->get(self::TODAY)->assertSee('会議で言いすぎた');

        $id = app(DiaryService::class)->open($this->user, CarbonImmutable::parse('2026-12-29'))->worries->sole()->id;
        $this->post("/worries/{$id}/release")->assertRedirect(self::TODAY);
        $this->post("/worries/{$id}/release")->assertRedirect();

        $this->get(self::TODAY)->assertDontSee('会議で言いすぎた')->assertSee('1つ流しました');
    }

    public function test_他人の記録は触れない(): void
    {
        $diary = app(DiaryService::class);
        $day = $diary->open($this->user, CarbonImmutable::parse('2026-12-29'));
        $item = $day->items()->create(['title' => '内緒', 'points' => 1]);
        $worry = $day->worries()->create(['body' => '秘密']);
        $habit = $diary->addHabit($this->user, ['title' => '習慣', 'points' => 1, 'repeat_type' => 'daily']);

        $this->actingAs(User::factory()->create());

        $this->patch("/items/{$item->id}", ['is_checked' => '1'])->assertNotFound();
        $this->delete("/items/{$item->id}")->assertNotFound();
        $this->delete("/habits/{$habit->id}")->assertNotFound();
        $this->post("/worries/{$worry->id}/release");
        $this->assertModelExists($worry);
        $this->get(self::TODAY)->assertDontSee('内緒')->assertDontSee('秘密');
    }

    public function test_未来の日と存在しない日は開けない(): void
    {
        $this->actingAs($this->user);

        foreach (['/days/2026-12-30', '/days/2026-02-30', '/calendar/2027-01'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_カレンダーに合格した日数が出る(): void
    {
        $this->actingAs($this->user)->post('/days/2026-12-25/items', ['title' => '賞与が満額である', 'points' => 5]);

        $this->get('/calendar')->assertOk()
            ->assertSee('合格 <strong>1</strong> 日', false)
            ->assertSee('12月25日 5点 合格')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/calendar/2026-11')->assertOk()->assertSee('合格 <strong>0</strong> 日', false);
    }

    public function test_いつもの項目を登録すると今日に並ぶ(): void
    {
        $this->actingAs($this->user)
            ->post('/habits', ['title' => '同僚に挨拶する', 'points' => 1, 'repeat_type' => 'weekday', 'on_date' => ''])
            ->assertRedirect('/habits')->assertSessionHasNoErrors();
        $this->post('/habits', ['title' => '賞与', 'points' => 3, 'repeat_type' => 'date', 'on_date' => '2026-12-30'])->assertSessionHasNoErrors();
        $this->post('/habits', ['title' => '昔', 'points' => 3, 'repeat_type' => 'date', 'on_date' => '2026-12-01'])->assertSessionHasErrors('on_date');

        $this->get('/habits')->assertSee('同僚に挨拶する')->assertSee('12月30日だけ');
        $this->get(self::TODAY)->assertSee('同僚に挨拶する')->assertDontSee('賞与');
    }

    public function test_登録を閉じると誰も登録できない(): void
    {
        config(['diary.registration_open' => false]);

        $this->get('/login')->assertOk()->assertDontSee('はじめての方');
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'email' => 'new@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
        ])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_nginx越しでもhttpsのURLになる(): void
    {
        $this->get('/', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'score.example.com'])
            ->assertRedirect('https://score.example.com/login');
    }

    public function test_共有カードの画像は絶対URLで_日記の中身は載らない(): void
    {
        $this->actingAs($this->user)->post(self::TODAY.'/items', ['title' => '内緒の項目', 'points' => 1]);
        $head = str($this->get(self::TODAY)->assertOk()->getContent())->before('</head>')->toString();

        $this->assertMatchesRegularExpression('#og:image" content="https?://[^"]+/ogp\.png#', $head);
        $this->assertStringContainsString('summary_large_image', $head);
        $this->assertStringNotContainsString('内緒の項目', $head);
        $this->assertFileExists(public_path('ogp.png'));
    }
}
