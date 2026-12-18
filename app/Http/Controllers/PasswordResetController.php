<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.password', ['reset' => false]);
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $exception) {
            Log::warning('Password reset email could not be sent.', ['exception' => $exception::class]);
            return back()->withErrors(['email' => 'Email reset password belum dapat dikirim. Periksa konfigurasi SMTP.'])->onlyInput('email');
        }

        if ($status === Password::InvalidUser) {
            return back()->withErrors(['email' => 'Email tersebut belum terdaftar. Periksa kembali atau buat akun terlebih dahulu.'])->onlyInput('email');
        }

        if ($status !== Password::ResetLinkSent) {
            return back()->withErrors(['email' => __($status)])->onlyInput('email');
        }

        return back()->with('status', 'Jika email terdaftar, tautan reset password telah dikirim. Periksa kotak masuk dan folder spam.');
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.password', ['reset' => true, 'token' => $token, 'email' => $request->query('email', '')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PasswordReset
            ? to_route('login')->with('status', 'Password berhasil direset. Silakan login dengan password baru.')
            : back()->withErrors(['email' => __($status)])->onlyInput('email');
    }
}
