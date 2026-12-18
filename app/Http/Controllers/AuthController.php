<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\EmailActivationController;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt([...$credentials, 'status' => 'active'], $request->boolean('remember'))) {
            // Staff accounts are provisioned by an administrator, so email
            // activation should not block access to the admin dashboard.
            if (! $request->user()->can('access-admin') && ! $request->user()->hasVerifiedEmail()) {
                Auth::logout();
                return to_route('verification.notice', ['email' => $credentials['email']])
                    ->with('status', 'Aktifkan email Anda melalui tautan yang kami kirim sebelum login.');
            }
            $request->session()->regenerate();

            return redirect()->route($request->user()->can('access-admin') ? 'admin.dashboard' : 'landing');
        }

        return back()
            ->withErrors(['email' => 'The email or password is incorrect, or your account is inactive.'])
            ->onlyInput('email');
    }

    public function createRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['required', 'string', 'max:500'],
            'state' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'terms' => ['accepted'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'address' => $validated['address'],
            'state' => $validated['state'],
            'phone' => '+62'.$validated['phone'],
        ]);

        try {
            app(EmailActivationController::class)->sendActivation($user);
        } catch (\Throwable $exception) {
            Log::warning('Account activation email could not be sent.', ['user_id' => $user->id, 'exception' => $exception::class]);
        }

        return to_route('verification.notice', ['email' => $user->email])
            ->with('status', 'Pendaftaran berhasil. Periksa email Anda untuk tautan aktivasi sebelum login.');
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
