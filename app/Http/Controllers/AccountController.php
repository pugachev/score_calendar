<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account', ['user' => $request->user()]);
    }

    /** 退会。記録（habits, days, day_items, worries）は外部キーの連鎖で一緒に消える */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $user = $request->user();
        Auth::guard('web')->logout();

        DB::transaction(function () use ($user) {
            $user->forgetSessions();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login', status: 303)->with('status', '退会しました。記録はすべて削除しました。');
    }
}
