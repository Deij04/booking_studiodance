<?php

namespace App\Http\Controllers;

use App\Mail\AccountActivationMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Cache;

class EmailActivationController extends Controller
{
    public function notice(Request $request)
    {
        return view('auth.verify-email', ['email' => $request->query('email', '')]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::where('email', $data['email'])->whereNull('email_verified_at')->first();
        if ($user) {
            try {
                $this->sendActivation($user);
            } catch (\Throwable $exception) {
                Log::warning('Account activation email could not be sent.', ['user_id' => $user->id, 'exception' => $exception::class]);
                return to_route('verification.notice', ['email' => $data['email']])
                    ->withErrors(['email' => 'Email belum dapat dikirim. Periksa konfigurasi SMTP, lalu coba lagi.']);
            }
        }

        return to_route('verification.notice', ['email' => $data['email']])
            ->with('status', 'Jika akun tersebut belum aktif, tautan aktivasi sudah dikirim. Periksa inbox dan folder spam.');
    }

    public function activate(Request $request, User $user, string $hash)
    {
        abort_unless(hash_equals(sha1($user->email), $hash), 403);
        if (! $user->hasVerifiedEmail()) $user->markEmailAsVerified();

        return to_route('login')->with('status', 'Email berhasil diverifikasi. Silakan login ke akun Anda.');
    }

    public function sendActivation(User $user): void
    {
        // Ignore duplicate registration/resend requests arriving close together.
        $lockKey = 'account-activation-email:' . $user->getKey();
        if (! Cache::add($lockKey, true, now()->addMinute())) {
            return;
        }

        $url = URL::temporarySignedRoute('verification.activate', now()->addHours(24), [
            'user' => $user->getKey(),
            'hash' => sha1($user->email),
        ]);
        try {
            Mail::to($user->email)->send(new AccountActivationMail($user, $url));
        } catch (\Throwable $exception) {
            Cache::forget($lockKey);
            throw $exception;
        }
    }
}
