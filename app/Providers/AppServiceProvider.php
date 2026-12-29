<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // メールに載せるURLを、リクエストの Host ヘッダーで書き換えられないようにする
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
        }

        VerifyEmail::toMailUsing(fn (object $user, string $url) => $this->mail('メールアドレスの確認', [
            'lead' => '登録ありがとうございます。下のボタンを押すと、メールアドレスの確認が終わります。',
            'button' => 'メールアドレスを確認する',
            'url' => $url,
            'note' => 'このリンクは'.config('auth.verification.expire', 60).'分間使えます。登録した覚えがない場合は、このメールを無視してください。',
        ]));

        ResetPassword::toMailUsing(fn (object $user, string $token) => $this->mail('パスワードの再設定', [
            'lead' => 'パスワードを再設定するには、下のボタンを押して、新しいパスワードを決めてください。',
            'button' => 'パスワードを再設定する',
            'url' => route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]),
            'note' => 'このリンクは'.config('auth.passwords.users.expire').'分間使えます。心当たりがない場合は、このメールを無視してください。パスワードは変わりません。',
        ]));
    }

    private function mail(string $subject, array $data): MailMessage
    {
        return (new MailMessage)
            ->subject($subject.' | '.config('diary.name'))
            ->view(['html' => 'mail.action', 'text' => 'mail.action-text'], $data + ['heading' => $subject]);
    }
}
