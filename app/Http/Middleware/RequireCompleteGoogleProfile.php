<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCompleteGoogleProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->google_id && ! $user->hasCompleteProfile()) {
            $request->session()->put('profile_completion_intended', $request->getRequestUri());

            return to_route('user.profile', ['edit' => 1])
                ->with('status', 'Lengkapi profil terlebih dahulu sebelum membuat booking.');
        }

        return $next($request);
    }
}
