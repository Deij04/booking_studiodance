<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request)
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 503, 'Login Google belum dikonfigurasi.');

        // Keep the browser on the same host as the registered callback so the
        // session cookie carrying OAuth state is sent back to this app.
        $callback = parse_url(config('services.google.redirect'));
        if (! empty($callback['scheme']) && ! empty($callback['host'])) {
            $callbackOrigin = $callback['scheme'].'://'.$callback['host']
                .(isset($callback['port']) ? ':'.$callback['port'] : '');
            if (strcasecmp(rtrim($request->getSchemeAndHttpHost(), '/'), rtrim($callbackOrigin, '/')) !== 0) {
                return redirect()->away($callbackOrigin.route('google.redirect', [], false));
            }
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'include_granted_scopes' => 'true',
        ]);

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request)
    {
        $expectedState = $request->session()->pull('google_oauth_state');
        abort_unless($expectedState && $request->filled('state') && hash_equals($expectedState, $request->string('state')->toString()), 403, 'Sesi login Google tidak valid. Silakan coba lagi.');
        if ($request->filled('error') || ! $request->filled('code')) {
            return to_route('login')->withErrors(['email' => 'Login Google dibatalkan atau tidak berhasil.']);
        }

        try {
            $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'code' => $request->string('code')->toString(),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => config('services.google.redirect'),
                'grant_type' => 'authorization_code',
            ]);
            if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
                return to_route('login')->withErrors(['email' => 'Google tidak dapat memverifikasi login. Silakan coba lagi.']);
            }

            $profileResponse = Http::withToken($tokenResponse->json('access_token'))
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
            if (! $profileResponse->successful()) {
                return to_route('login')->withErrors(['email' => 'Profil Google tidak dapat dibaca. Silakan coba lagi.']);
            }
            $profile = $profileResponse->json();
        } catch (\Throwable $exception) {
            Log::warning('Google OAuth request failed.', ['exception' => $exception::class]);
            return to_route('login')->withErrors(['email' => 'Layanan Google sedang tidak dapat dijangkau. Silakan coba lagi.']);
        }

        $googleId = $profile['sub'] ?? null;
        $email = isset($profile['email']) ? Str::lower($profile['email']) : null;
        abort_unless($googleId && $email && filter_var($email, FILTER_VALIDATE_EMAIL) && filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN), 403, 'Google harus memberikan alamat email yang sudah diverifikasi.');

        $user = User::where('google_id', $googleId)->first() ?? User::where('email', $email)->first();
        $newGoogleRegistration = ! $user;
        if ($user && $user->google_id && ! hash_equals($user->google_id, $googleId)) {
            return to_route('login')->withErrors(['email' => 'Email tersebut sudah terhubung ke akun Google lain.']);
        }
        if (! $user) {
            $user = User::create([
                'name' => $profile['name'] ?? Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleId,
                'password' => Str::random(64),
                'email_verified_at' => now(),
            ]);
        } else {
            if ($user->status !== 'active') {
                return to_route('login')->withErrors(['email' => 'Akun ini tidak aktif. Hubungi admin.']);
            }
            $user->forceFill(['google_id' => $googleId, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if (! $user->hasCompleteProfile()) {
            $response = to_route('user.profile', ['edit' => 1]);

            return $newGoogleRegistration
                ? $response->with('google_registration_welcome', true)
                : $response->with('status', 'Lengkapi profil sebelum mulai membuat booking.');
        }

        return redirect()->route($user->can('access-admin') ? 'admin.dashboard' : 'landing');
    }
}
