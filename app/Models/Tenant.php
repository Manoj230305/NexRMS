<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'property_id',
        'booking_request_id',
        'name',
        'email',
        'mobile',
        'address',
        'monthly_rent',
        'security_deposit',
        'start_date',
        'duration',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'float',
            'security_deposit' => 'float',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function bookingRequest(): BelongsTo
    {
        return $this->belongsTo(BookingRequest::class);
    }

    public function rentRecords(): HasMany
    {
        return $this->hasMany(RentRecord::class)->orderByDesc('billing_cycle');
    }
}
