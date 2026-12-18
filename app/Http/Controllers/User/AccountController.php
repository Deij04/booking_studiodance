<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function profile(Request $request): View
    {
        $user = $request->user();
        $memberships = $user->memberships()->with('membershipPlan.studio')->validOn(today()->toDateString())->latest('id')->get();

        return view('user.account.profile', compact('user', 'memberships'));
    }

    public function history(Request $request): View
    {
        $user = $request->user();

        return view('user.account.history', [
            'bookings' => $user->bookings()->with(['studio', 'payment', 'settlement'])->latest('id')->paginate(10, ['*'], 'bookings_page')->withQueryString(),
            'registrations' => $user->classRegistrations()->with(['classSchedule.danceClass', 'payment', 'settlement'])->latest('id')->paginate(10, ['*'], 'classes_page')->withQueryString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [$user->google_id ? 'required' : 'nullable', 'string', 'max:25'],
            'address' => [$user->google_id ? 'required' : 'nullable', 'string', 'max:500'],
            'state' => [$user->google_id ? 'required' : 'nullable', 'string', 'max:100'],
        ]);

        $user->update($validated);

        $destination = $request->session()->pull('profile_completion_intended', route('user.profile'));

        return redirect()->to($destination)->with('status', 'Profil berhasil diperbarui.');
    }
}
