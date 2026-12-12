<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // An account that was turned off is logged out right away.
        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'This account is turned off. Please ask the store owner.',
            ]);
        }

        // First-time login: the person must choose their own password first.
        if ($user && $user->must_change_password) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
