<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    use SendsMail;

    public function request(): View
    {
        return view('auth.forgot');
    }

    public function email(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'string', 'lowercase', 'email']]);

        $sent = $this->trySending(fn () => Password::sendResetLink($credentials));

        // 登録の有無を他人に知られないよう、どのアドレスでも同じ文にする
        return back()->with($sent
            ? ['status' => __('passwords.sent')]
            : ['problem' => __('passwords.mail_failed')]);
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->string('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'lowercase', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        $credentials['password_confirmation'] = $request->input('password_confirmation');

        $result = Password::reset($credentials, function (User $user, string $password) {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // メールを受け取れた本人なので、アドレスの確認も済んだことにする
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
            $user->forgetSessions();
        });

        // アドレスが未登録の場合も「リンクが無効」と同じ文にする
        return $result === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('passwords.reset'))
            : back()->withInput($request->only('email'))->withErrors(['email' => __('passwords.token')]);
    }
}
