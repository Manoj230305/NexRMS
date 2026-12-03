<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'activePage' => 'settings',
            'owner' => Auth::user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $owner = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($owner->id)],
            'mobile' => ['required', 'string', 'regex:/^(\+?91[\s\-]?)?[6-9]\d{9}$|^\d{10}$/'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit mobile number.',
        ]);

        $owner->update([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'mobile' => preg_replace('/\s+/', '', $data['mobile']),
        ]);

        return back()->with('success', 'Owner profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ]);

        Auth::user()->update([
            'password' => $data['password'],
        ]);

        return back()->with('success', 'Owner password updated successfully.');
    }
}
