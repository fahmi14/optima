<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'nip' => ['required', 'string', 'max:50'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'nip.required' => 'NIP wajib diisi sebagai syarat verifikasi.',
        ]);

        $user = User::where('email', trim($data['email']))->first();

        if (!$user) {
            return back()
                ->withInput($request->only('email', 'nip'))
                ->withErrors(['email' => 'Email tidak ditemukan dalam sistem.']);
        }

        $storedNip = preg_replace('/\s+/', '', (string) ($user->nip ?? ''));
        $inputNip = preg_replace('/\s+/', '', (string) $data['nip']);

        if ($storedNip === '') {
            return back()
                ->withInput($request->only('email', 'nip'))
                ->withErrors(['nip' => 'Akun ini belum memiliki NIP terdaftar. Silakan hubungi Admin.']);
        }

        if ($storedNip !== $inputNip) {
            return back()
                ->withInput($request->only('email', 'nip'))
                ->withErrors(['nip' => 'NIP tidak sesuai dengan data akun tersebut.']);
        }

        $token = Password::createToken($user);

        return redirect()->route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);
    }
}
