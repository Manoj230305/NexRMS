<?php

namespace App\Providers;

use App\Models\BookingRequest;
use App\Models\RentRecord;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by($email . '|' . $request->ip()),
                Limit::perMinute(15)->by($request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('booking', function (Request $request) {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        View::composer(['layouts.user', 'user.*'], function ($view) {
            $owner = Schema::hasTable('users')
                ? User::where('role', 'owner')->first()
                : null;

            $rawMobile = trim((string) (config('app.contact.mobile') ?: ($owner?->mobile ?? '9842392135')));
            if ($rawMobile !== '' && ! str_starts_with($rawMobile, '+')) {
                $digits = preg_replace('/\D+/', '', $rawMobile);
                if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                    $rawMobile = '+91 ' . substr($digits, 2);
                } elseif (strlen($digits) === 10) {
                    $rawMobile = '+91 ' . $digits;
                } else {
                    $rawMobile = '+91 ' . $rawMobile;
                }
            }

            $ownerInfo = [
                'name' => config('app.contact.name') ?: ($owner?->name ?? 'NexRent Property Management'),
                'email' => config('app.contact.email') ?: 'chiwakumar1972@gmail.com',
                'mobile' => $rawMobile,
            ];

            $view->with('ownerInfo', $ownerInfo);
        });

        View::composer(['layouts.admin', 'admin.*'], function ($view) {
            if (! Schema::hasTable('rent_records') || ! Schema::hasTable('booking_requests')) {
                return;
            }

            $currentCycle = now()->format('Y-m');
            $unpaidRentCount = RentRecord::whereIn('status', ['Pending', 'Partial', 'Overdue'])->count();
            $pendingBookingsCount = BookingRequest::where('status', 'Pending')->count();

            $overdueRecords = RentRecord::with(['tenant', 'property'])
                ->where('status', 'Overdue')
                ->latest('due_date')
                ->take(3)
                ->get();

            $pendingBookings = BookingRequest::with('property')
                ->where('status', 'Pending')
                ->latest()
                ->take(3)
                ->get();

            $view->with('adminShell', [
                'currentCycle' => $currentCycle,
                'unpaidRentCount' => $unpaidRentCount,
                'pendingBookingsCount' => $pendingBookingsCount,
                'overdueRecords' => $overdueRecords,
                'pendingBookings' => $pendingBookings,
            ]);
        });
    }
}
