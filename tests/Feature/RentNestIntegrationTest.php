<?php

namespace Tests\Feature;

use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RentNestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RentNestIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RentNestSeeder::class);
    }

    protected function owner(): User
    {
        return User::where('role', 'owner')->firstOrFail();
    }

    protected function customer(): User
    {
        return User::where('role', 'customer')->firstOrFail();
    }

    public function test_public_user_portal_browsing_and_filtering(): void
    {
        $this->get('/')->assertOk()->assertSee('Featured Rental Properties');
        $this->get('/properties')->assertOk()->assertSee('Our Properties');
        $this->get('/properties?q=Madurai&available_only=1')->assertOk();

        $prop = Property::where('status', 'Available')->firstOrFail();
        $this->get("/properties/{$prop->id}")->assertOk()->assertSee($prop->name)->assertSee('Book Now');
    }

    public function test_route_protection_and_property_preservation_across_customer_login(): void
    {
        $availableProp = Property::where('status', 'Available')->firstOrFail();

        // Guests are redirected to respective login pages
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get("/booking/{$availableProp->id}")->assertRedirect('/login');

        // Preserving selected property across login
        $this->get("/login?propertyId={$availableProp->id}")
            ->assertOk()
            ->assertSee('Continuing booking for: ' . $availableProp->name);

        $this->post('/login', [
            'email' => 'demo@nexrms.in',
            'password' => 'password123',
            'property_id' => $availableProp->id,
        ])->assertRedirect("/booking/{$availableProp->id}");

        // Customer cannot access Admin Portal
        $this->actingAs($this->customer())
            ->get('/admin/dashboard')
            ->assertRedirect('/');
    }

    public function test_customer_registration_booking_submission_and_owner_review(): void
    {
        $availableProp = Property::where('status', 'Available')->firstOrFail();

        $this->post('/register', [
            'name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'mobile' => '9876543211',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'property_id' => $availableProp->id,
        ])->assertRedirect("/booking/{$availableProp->id}");

        $newCustomer = User::where('email', 'newcustomer@example.com')->firstOrFail();

        // Submit booking request
        $response = $this->actingAs($newCustomer)->post("/booking/{$availableProp->id}", [
            'customer_name' => 'Test Customer',
            'email' => 'newcustomer@example.com',
            'mobile' => '9876543211',
            'move_in_date' => now()->addDays(5)->toDateString(),
            'rental_duration' => '11 Months',
            'message' => 'Looking forward to viewing.',
        ]);

        $booking = BookingRequest::where('user_id', $newCustomer->id)->latest('id')->firstOrFail();
        $response->assertRedirect("/booking-success/{$booking->id}");

        $this->actingAs($newCustomer)
            ->get("/booking-success/{$booking->id}")
            ->assertOk()
            ->assertSee($booking->reference_no);

        // Other customer cannot view someone else's confirmation
        $this->actingAs($this->customer())
            ->get("/booking-success/{$booking->id}")
            ->assertForbidden();

        // Owner approves booking request
        $this->actingAs($this->owner())
            ->patch("/admin/bookings/{$booking->id}/approve")
            ->assertRedirect();

        $this->assertEquals('Approved', $booking->fresh()->status);
    }

    public function test_admin_property_crud_and_image_upload(): void
    {
        Storage::fake('public');

        $this->actingAs($this->owner())
            ->post('/admin/properties', [
                'name' => 'Test Sunset Villa',
                'type' => 'Villa',
                'location' => 'Adyar, Chennai',
                'address' => 'No. 55, Sunset Avenue, Adyar, Chennai 600020',
                'bedrooms' => 3,
                'bathrooms' => 3,
                'monthly_rent' => 28000,
                'security_deposit' => 56000,
                'status' => 'Available',
                'description' => 'Spacious test villa with private lawn and covered parking.',
                'amenities' => ['Covered Parking', 'Power Backup'],
                'images' => [UploadedFile::fake()->image('villa.jpg')],
            ])->assertRedirect('/admin/properties');

        $created = Property::where('name', 'Test Sunset Villa')->firstOrFail();
        $this->assertCount(1, $created->images);
    }

    public function test_tenant_assignment_single_active_rule_and_end_tenancy(): void
    {
        $availableProp = Property::where('status', 'Available')->firstOrFail();
        $rentedProp = Property::where('status', 'Rented')->firstOrFail();

        // Cannot assign tenant to already Rented property
        $this->actingAs($this->owner())
            ->post('/admin/tenants', [
                'name' => 'Duplicate Attempt',
                'email' => 'dup@example.com',
                'mobile' => '9876500000',
                'address' => '10, Main Road, Madurai',
                'property_id' => $rentedProp->id,
                'monthly_rent' => 15000,
                'security_deposit' => 30000,
                'start_date' => now()->toDateString(),
                'duration' => '11 Months',
            ])->assertSessionHasErrors('property_id');

        // Assign tenant to Available property
        $this->actingAs($this->owner())
            ->post('/admin/tenants', [
                'name' => 'Meera Nair',
                'email' => 'meera@example.com',
                'mobile' => '9876511111',
                'address' => '12, Lake View Road, Madurai',
                'property_id' => $availableProp->id,
                'monthly_rent' => $availableProp->monthly_rent,
                'security_deposit' => $availableProp->security_deposit,
                'start_date' => now()->toDateString(),
                'duration' => '11 Months',
            ])->assertRedirect('/admin/tenants');

        $this->assertEquals('Rented', $availableProp->fresh()->status);
        $tenant = Tenant::where('email', 'meera@example.com')->firstOrFail();

        // End tenancy restores property to Available
        $this->actingAs($this->owner())
            ->patch("/admin/tenants/{$tenant->id}/end-tenancy")
            ->assertRedirect('/admin/tenants');

        $this->assertEquals('Vacated', $tenant->fresh()->status);
        $this->assertEquals('Available', $availableProp->fresh()->status);
    }

    public function test_rent_generation_partial_payments_and_reports(): void
    {
        $owner = $this->owner();
        $futureCycle = '2027-02';

        // Generate monthly rent records for future cycle
        $this->actingAs($owner)
            ->post('/admin/rent/generate', [
                'billing_cycle' => $futureCycle,
                'due_day' => 5,
            ])->assertRedirect("/admin/rent?cycle={$futureCycle}");

        $record = RentRecord::where('billing_cycle', $futureCycle)->firstOrFail();
        $half = floor($record->amount_due / 2);
        $remainder = $record->amount_due - $half;

        // Partial payment 1
        $this->actingAs($owner)
            ->post('/admin/rent/payments', [
                'rent_record_id' => $record->id,
                'amount' => $half,
                'payment_date' => '2027-02-02',
                'payment_method' => 'UPI',
                'reference' => 'UPI-PART-1',
            ])->assertRedirect();

        $record->refresh();
        $this->assertEquals('Partial', $record->status);
        $this->assertEquals($remainder, $record->balance);

        // Partial payment 2 settles in full
        $this->actingAs($owner)
            ->post('/admin/rent/payments', [
                'rent_record_id' => $record->id,
                'amount' => $remainder,
                'payment_date' => '2027-02-04',
                'payment_method' => 'Bank Transfer',
                'reference' => 'NEFT-PART-2',
            ])->assertRedirect();

        $record->refresh();
        $this->assertEquals('Paid', $record->status);
        $this->assertEquals(0.0, $record->balance);

        // Dashboard, Reports & Excel export
        $this->actingAs($owner)->get('/admin/dashboard')->assertOk();
        $this->actingAs($owner)->get('/admin/reports')->assertOk();
        $this->actingAs($owner)
            ->get('/admin/reports/export?period=ALL')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($owner)->get('/admin/settings')->assertOk();
    }
}
