<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    /**
     * Handle an incoming request.
     *
     * Ensures the user is an admin (exists in admins table with login matching email)
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        $user = $request->user();

        // Check if user exists in admins table
        $isAdmin = Admin::where('login', $user->email)->exists();

        if (!$isAdmin) {
            abort(403, 'Admin access required.');
        }

        return $next($request);
    }
}
