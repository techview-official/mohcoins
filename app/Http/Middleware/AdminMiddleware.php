<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle incoming requests to the admin area.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // If the user is not logged in, redirect to the login page.
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // If the account is not active, log the user out
        // and invalidate the current session.
        if ($user->status !== 'active') {
            auth()->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Your account has been blocked.',
            ]);
        }

        // Only admin and superadmin users can access the admin area.
        if (!in_array($user->role, ['admin', 'superadmin'])) {
            return redirect()->route('home')->withErrors([
                'error' => 'You do not have permission to access this section.',
            ]);
        }

        return $next($request);
    }
}