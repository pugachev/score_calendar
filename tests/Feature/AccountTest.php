<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DiaryService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['email' => 'new@example.com', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'];

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('ja');
    }

    private function verifyUrl(User $user, ?string $email = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($email ?? $user->email),
        ]);
    }

    private function resetToken(User $user): string
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        return Notification::sent($user, ResetPassword::class)->sole()->token;
    }

    public function test_規約に同意しないと登録できない(): void
    {
        $this->post('/register', self::FORM)->assertSessionHasErrors('terms');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_登録すると確認メールが届き_確認するまで使えない(): void
    {
        Notification::fake();
        $this->post('/register', self::FORM + ['terms' => '1'])->assertRedirect('/email/verify');

        $user = User::sole();
        $this->assertNotNull($user->terms_accepted_at);
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
        $this->get('/calendar')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertSee('new@example.com');

        $this->get($this->verifyUrl($user))->assertRedirect('/');
        $this->actingAs($user->fresh())->get('/')->assertSessionHas('status');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user->fresh())->get('/calendar')->assertOk();
    }

    public function test_ログインしていない端末でも確認できる(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->verifyUrl($user))->assertRedirect('/login');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertGuest();
    }

    public function test_書き換えたリンクや期限切れでは確認できない(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->verifyUrl($user);

        $this->get($url.'x')->assertSessionHas('problem');
        $this->get($this->verifyUrl($user, 'other@example.com'))->assertSessionHas('problem');
        $this->travel(2)->hours();
        $this->get($url)->assertSessionHas('problem');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_メールの文面は日本語でリンクが入る(): void
    {
        $user = User::factory()->unverified()->create();

        foreach ([new VerifyEmail, new ResetPassword('abc123')] as $notification) {
            $mail = $notification->toMail($user);
            $html = view($mail->view['html'], $mail->viewData)->render();
            $text = view($mail->view['text'], $mail->viewData)->render();
            $this->assertStringContainsString('点数カレンダー', $mail->subject);
            $this->assertStringContainsString(e($mail->viewData['url']), $html);
            $this->assertStringContainsString($mail->viewData['url'], $text);
        }
    }

    public function test_パスワードを再設定すると新しいほうだけでログインでき_他の端末は切れる(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $token = $this->resetToken($user);
        $this->get("/reset-password/{$token}?email=".urlencode($user->email))->assertOk()->assertSee($user->email);

        $form = ['token' => $token, 'email' => $user->email, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'];
        $this->post('/reset-password', $form)->assertRedirect('/login')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
        $this->assertDatabaseCount('sessions', 0);
        $this->post('/reset-password', $form)->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $user->email, 'password' => 'brand-new-pass'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_再設定の期限は60分(): void
    {
        $user = User::factory()->create();
        $token = $this->resetToken($user);
        $this->travel(61)->minutes();

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_未登録のアドレスでも同じ文を返す(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/forgot-password', ['email' => $user->email])->getSession()->get('status');
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com'])->getSession()->get('status');

        $this->assertSame($known, $unknown);
        Notification::assertCount(1);
    }

    public function test_メールが送れなくてもエラー画面にならない(): void
    {
        Mail::shouldReceive('mailer')->andThrow(new TransportException('down'));
        $this->app->instance('mail.manager', Mail::getFacadeRoot());

        $this->post('/register', self::FORM + ['terms' => '1'])
            ->assertRedirect('/email/verify')->assertSessionHas('problem');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_退会にはパスワードが必要で_本人の記録だけがすべて消える(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        $diary = app(DiaryService::class);
        foreach ([$user, $other] as $owner) {
            $diary->addHabit($owner, ['title' => '散歩', 'points' => 2, 'repeat_type' => 'daily']);
            $diary->open($owner, $diary->today())->worries()->create(['body' => 'x']);
        }

        $this->actingAs($user)->delete('/account', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertModelExists($user);

        $this->delete('/account', ['password' => 'password'])->assertRedirect('/login');
        $this->assertGuest();
        $this->assertModelMissing($user);
        foreach (['users', 'habits', 'days', 'day_items', 'worries'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }
    }

    public function test_規約とポリシーは誰でも読め_連絡先が載る(): void
    {
        config(['diary.operator' => '運営太郎', 'diary.contact' => 'help@example.com']);

        foreach (['/terms', '/privacy'] as $url) {
            $this->get($url)->assertOk()->assertSee('運営太郎')->assertSee('help@example.com');
        }
    }
}
