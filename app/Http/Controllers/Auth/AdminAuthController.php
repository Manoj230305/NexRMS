<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isOwner()) {
            return redirect()->route('admin.dashboard');
        }

        $totalUnits = Property::count();
        $rentedUnits = Property::where('status', 'Rented')->count();
        $monthlyTarget = (float) Property::where('status', 'Rented')->sum('monthly_rent');
        $occupancyPct = $totalUnits > 0 ? round(($rentedUnits / $totalUnits) * 100, 1) : 0;

        return view('admin.auth.login', compact('totalUnits', 'monthlyTarget', 'occupancyPct'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        if (! Auth::attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'role' => 'owner',
        ])) {
            return back()
                ->withErrors(['email' => 'Invalid owner email or password.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Signed in to RentNest Admin Portal.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Signed out of Admin Portal.');
    }
}
