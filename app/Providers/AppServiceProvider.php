<?php

namespace App\Providers;

use App\Models\BookingRequest;
use App\Models\RentRecord;
use App\Models\User;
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
        View::composer(['layouts.user', 'user.*'], function ($view) {
            static $ownerInfo = null;

            if ($ownerInfo === null) {
                $owner = Schema::hasTable('users')
                    ? User::where('role', 'owner')->first()
                    : null;

                $ownerInfo = [
                    'name' => $owner?->name ?? 'Shivakumar T K',
                    'email' => $owner?->email ?? 'shivakumartk72@gmail.com',
                    'mobile' => $owner?->mobile ?? '9842392135',
                ];
            }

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
