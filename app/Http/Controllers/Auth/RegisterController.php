<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    use SendsMail;

    public function create(): View
    {
        abort_unless(config('diary.registration_open'), 404);

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('diary.registration_open'), 404);

        $validated = $request->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'terms' => ['accepted'],
        ]);

        $user = new User(['email' => $validated['email'], 'password' => $validated['password']]);
        $user->forceFill(['terms_accepted_at' => now()])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $sent = $this->trySending(fn () => $user->sendEmailVerificationNotification());

        return redirect()->route('verification.notice')
            ->with($sent ? [] : ['problem' => __('passwords.mail_failed')]);
    }
}
