<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $loginValue = trim($credentials['email']);
        $remember = $request->boolean('remember');

        $authenticated = false;
        if (filter_var($loginValue, FILTER_VALIDATE_EMAIL)) {
            $authenticated = Auth::attempt(['email' => $loginValue, 'password' => $credentials['password']], $remember);
        } else {
            $authenticated = Auth::attempt(['username' => $loginValue, 'password' => $credentials['password']], $remember)
                || Auth::attempt(['name' => $loginValue, 'password' => $credentials['password']], $remember);
        }

        if ($authenticated) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali, ' . Auth::user()->name . '.');
        }

        return back()
            ->withErrors(['email' => 'Email/username atau kata sandi yang Anda masukkan salah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar.');
    }
}
