<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Restrict route access to a specific user role ('owner' or 'customer').
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! Auth::check()) {
            if ($role === 'owner' || $request->is('admin') || $request->is('admin/*')) {
                return redirect()->route('admin.login');
            }

            return redirect()->route('login');
        }

        $user = $request->user();

        if ($user->role !== $role) {
            if ($role === 'owner') {
                return redirect()->route('home')->with('error', 'Access denied. Only the property owner can access the Admin Portal.');
            }

            return redirect()->route('admin.dashboard')->with('error', 'This action is reserved for customer accounts.');
        }

        return $next($request);
    }
}
