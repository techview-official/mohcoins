<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    /**
     * Handle an incoming request and check the user's account status.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // If the user is logged in and their account is not active
        if (auth()->check() && auth()->user()->status !== 'active') {

            // Allow login and logout requests to pass through
            // to prevent redirect/logout loops.
            if ($request->routeIs('login', 'logout')) {
                return $next($request);
            }

            // Log out blocked or suspicious users.
            auth()->logout();

            // Invalidate the current session and regenerate the CSRF token.
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Return a JSON response for API/AJAX requests.
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Your account has been blocked.',
                ], 401);
            }

            // Redirect the user to the login page with an error message.
            return redirect()->route('login')->withErrors([
                'login' => 'Your account has been blocked due to suspicious or fraudulent activity.',
            ]);
        }

        return $next($request);
    }
}