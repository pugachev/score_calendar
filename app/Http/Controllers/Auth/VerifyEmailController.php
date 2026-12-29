<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    use SendsMail;

    /** 「メールを確認してください」の画面 */
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('today')
            : view('auth.verify');
    }

    /**
     * メールのリンク。署名付きURLなので、ログインしていない端末で開いても確認できる
     */
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::find($id);

        if (! $request->hasValidSignature() || ! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route($request->user() ? 'verification.notice' : 'login')
                ->with('problem', 'リンクの期限が切れているか、正しくありません。ログインして、確認メールを送り直してください。');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route($request->user() ? 'today' : 'login')
            ->with('status', 'メールアドレスを確認しました。');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('today');
        }

        $sent = $this->trySending(fn () => $request->user()->sendEmailVerificationNotification());

        return redirect()->route('verification.notice')->with($sent
            ? ['status' => '確認メールを送りました。']
            : ['problem' => __('passwords.mail_failed')]);
    }
}
