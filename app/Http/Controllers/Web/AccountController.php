<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginAccountRequest;
use App\Http\Requests\RegisterAccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function registrationForm(): View
    {
        return view('account.register');
    }

    public function register(RegisterAccountRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                ...$request->safe()->only(['name', 'email', 'password']),
                'role' => 'member',
            ]);

            $user->member()->create([
                'name' => $user->name,
                'member_code' => 'FP-'.Str::upper(Str::random(10)),
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.index')->with('status', 'Akun FlipPlay siap digunakan.');
    }

    public function loginForm(): View
    {
        return view('account.login');
    }

    public function login(LoginAccountRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->safe()->only(['email', 'password']))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('catalog.index'));
    }

    public function logout(): RedirectResponse
    {
        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('catalog.index')->with('status', 'Kamu sudah keluar.');
    }
}
