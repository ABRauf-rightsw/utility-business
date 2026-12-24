<?php

namespace App\Http\Controllers;

use App\Http\Requests\Registration;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class IdentityController
{
    public function register(Registration $request)
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create($request->safe()->only('name', 'email', 'password'));
            $tenant = new Tenant;
            $tenant->name = $request->business;
            $tenant->industry = $request->industry;
            $tenant->city = $request->city;
            $tenant->phone = $request->phone;
            $tenant->save();
            $m = new Membership;
            $m->tenant_id = $tenant->id;
            $m->user_id = $user->id;
            $m->role = 'owner';
            $m->save();

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return redirect()->route('verification.notice');
    }

    public function login(Request $request)
    {
        if (! Auth::attempt($request->validate(['email' => 'required|email', 'password' => 'required|string']))) {
            return back()->withErrors(['email' => 'Check your email and password.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended($request->user()->platform_role === 'super' ? '/platform' : '/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgot(Request $request)
    {
        Password::sendResetLink($request->validate(['email' => 'required|email']));

        return back()->with('notice', 'If this email is registered, check your inbox for a reset link.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|string|ascii|min:12|max:72|confirmed']);
        $result = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });

        return $result === Password::PASSWORD_RESET ? redirect('/login')->with('notice', 'Password updated. Sign in again.') : back()->withErrors(['email' => __($result)]);
    }
}
