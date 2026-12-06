<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Property extends Model
{
    protected $fillable = [
        'name',
        'type',
        'location',
        'address',
        'bedrooms',
        'bathrooms',
        'area_sqft',
        'furnishing',
        'monthly_rent',
        'security_deposit',
        'status',
        'is_featured',
        'description',
        'amenities',
    ];

    protected function casts(): array
    {
        return [
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'area_sqft' => 'integer',
            'monthly_rent' => 'float',
            'security_deposit' => 'float',
            'is_featured' => 'boolean',
            'amenities' => 'array',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function activeTenant(): HasOne
    {
        return $this->hasOne(Tenant::class)->where('status', 'Active');
    }

    public function rentRecords(): HasMany
    {
        return $this->hasMany(RentRecord::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'Available';
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        $img = $this->relationLoaded('primaryImage')
            ? $this->primaryImage
            : ($this->relationLoaded('images') ? $this->images->first() : $this->primaryImage()->first());

        if ($img) {
            return $img->url;
        }

        return asset('user/assets/images/prop-apartment-1.jpg');
    }

    public function getSlugAttribute(): string
    {
        $slug = Str::slug(trim($this->name . ' ' . $this->location));

        return $slug !== '' ? $slug : 'property-' . $this->id;
    }

    public function getPublicUrlAttribute(): string
    {
        return route('properties.show', [
            'property' => $this->id,
            'slug' => $this->slug,
        ]);
    }
}
