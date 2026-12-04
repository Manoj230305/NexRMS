<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TenantRequest;
use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'All');

        $tenants = Tenant::with('property')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%")
                        ->orWhereHas('property', function ($pq) use ($q) {
                            $pq->where('name', 'like', "%{$q}%")
                                ->orWhere('location', 'like', "%{$q}%");
                        });
                });
            })
            ->when($status !== 'All' && in_array($status, ['Active', 'Vacated'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderByRaw("CASE WHEN status = 'Active' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get();

        $totalCount = Tenant::count();

        return view('admin.tenants.index', [
            'activePage' => 'tenants',
            'tenants' => $tenants,
            'totalCount' => $totalCount,
            'filters' => [
                'q' => $q,
                'status' => $status,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $availableProperties = Property::where('status', 'Available')->orderBy('name')->get();
        $booking = null;

        if ($request->filled('booking_id')) {
            $booking = BookingRequest::with('property')->find($request->query('booking_id'));
        }

        return view('admin.tenants.form', [
            'activePage' => 'tenants',
            'tenant' => null,
            'eligibleProperties' => $availableProperties,
            'prefillBooking' => $booking,
        ]);
    }

    public function store(TenantRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $error = DB::transaction(function () use ($data) {
            $property = Property::lockForUpdate()->findOrFail($data['property_id']);

            $hasActiveTenant = Tenant::where('property_id', $property->id)
                ->where('status', 'Active')
                ->exists();

            if (! $property->isAvailable() || $hasActiveTenant) {
                return 'This property already has an active tenant or is not Available.';
            }

            $tenant = Tenant::create([
                'property_id' => $property->id,
                'booking_request_id' => $data['booking_request_id'] ?? null,
                'name' => trim($data['name']),
                'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
                'mobile' => ! empty($data['mobile']) ? preg_replace('/\s+/', '', $data['mobile']) : null,
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'monthly_rent' => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'status' => 'Active',
            ]);

            $property->update(['status' => 'Rented']);

            // Generate initial rent record for current cycle so dashboard & rent tracking stay in sync
            $cycle = now()->format('Y-m');
            $dueDate = now()->startOfMonth()->addDays(4); // 5th of current month
            RentRecord::firstOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'billing_cycle' => $cycle,
                ],
                [
                    'property_id' => $property->id,
                    'due_date' => $dueDate->toDateString(),
                    'amount_due' => $tenant->monthly_rent,
                    'status' => $dueDate->lt(now()->startOfDay()) ? 'Overdue' : 'Pending',
                ]
            );

            return null;
        });

        if ($error) {
            return back()->withErrors(['property_id' => $error])->withInput();
        }

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', 'Tenant added and property marked Rented.');
    }

    public function edit(Tenant $tenant): View
    {
        $eligibleProperties = Property::where('status', 'Available')
            ->when($tenant->property_id, fn ($q) => $q->orWhere('id', $tenant->property_id))
            ->orderBy('name')
            ->get();

        return view('admin.tenants.form', [
            'activePage' => 'tenants',
            'tenant' => $tenant,
            'eligibleProperties' => $eligibleProperties,
            'prefillBooking' => null,
        ]);
    }

    public function update(TenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validated();

        $error = DB::transaction(function () use ($data, $tenant) {
            $newPropertyId = ! empty($data['property_id']) ? (int) $data['property_id'] : null;

            if ($tenant->status === 'Active' && $newPropertyId && $newPropertyId !== $tenant->property_id) {
                $newProp = Property::lockForUpdate()->findOrFail($newPropertyId);
                $hasActiveTenant = Tenant::where('property_id', $newProp->id)
                    ->where('status', 'Active')
                    ->where('id', '!=', $tenant->id)
                    ->exists();

                if (! $newProp->isAvailable() || $hasActiveTenant) {
                    return 'Only Available properties without an active tenant can be assigned.';
                }

                if ($tenant->property_id) {
                    Property::whereKey($tenant->property_id)->update(['status' => 'Available']);
                }

                $newProp->update(['status' => 'Rented']);
            }

            $tenant->update([
                'property_id' => $tenant->status === 'Active' ? $newPropertyId : $tenant->property_id,
                'name' => trim($data['name']),
                'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
                'mobile' => ! empty($data['mobile']) ? preg_replace('/\s+/', '', $data['mobile']) : null,
                'address' => ! empty($data['address']) ? trim($data['address']) : null,
                'monthly_rent' => $data['monthly_rent'],
                'security_deposit' => $data['security_deposit'],
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
            ]);

            return null;
        });

        if ($error) {
            return back()->withErrors(['property_id' => $error])->withInput();
        }

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', 'Tenant updated successfully.');
    }

    public function endTenancy(Tenant $tenant): RedirectResponse
    {
        if ($tenant->status === 'Vacated') {
            return back()->with('error', 'This tenancy has already ended.');
        }

        DB::transaction(function () use ($tenant) {
            $propertyId = $tenant->property_id;

            $tenant->update([
                'status' => 'Vacated',
                'end_date' => $tenant->end_date ?? now()->toDateString(),
            ]);

            if ($propertyId) {
                Property::whereKey($propertyId)->update(['status' => 'Available']);
            }
        });

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Tenancy ended for {$tenant->name}. Property is now Available.");
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $name = $tenant->name;

        DB::transaction(function () use ($tenant) {
            if ($tenant->status === 'Active' && $tenant->property_id) {
                Property::whereKey($tenant->property_id)->update(['status' => 'Available']);
            }

            $tenant->delete();
        });

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "{$name} removed.");
    }
}
