<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public const TYPES = [
        'Apartment',
        'House',
        'Villa',
        'Independent House',
        'Studio',
    ];

    public const AMENITIES = [
        'Covered Parking',
        'Two-Wheeler Parking',
        'Wi-Fi Ready',
        'Air Conditioning',
        'Lift Access',
        'Power Backup',
        '24/7 Security',
        'Modular Kitchen',
        'Balcony',
        'Garden Lawn',
        '24/7 Water Supply',
        'Pet Friendly',
    ];

    public const PRESET_IMAGES = [
        ['label' => 'Apartment', 'path' => 'user/assets/images/prop-apartment-1.jpg'],
        ['label' => 'House', 'path' => 'user/assets/images/prop-house-1.jpg'],
        ['label' => 'Villa', 'path' => 'user/assets/images/prop-villa-1.jpg'],
        ['label' => 'Highrise', 'path' => 'user/assets/images/prop-apartment-2.jpg'],
        ['label' => 'Duplex', 'path' => 'user/assets/images/prop-apartment-3.jpg'],
        ['label' => 'Home Hero', 'path' => 'user/assets/images/hero-home.jpg'],
    ];

    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $presetPaths = array_column(self::PRESET_IMAGES, 'path');

        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'type' => ['required', Rule::in(self::TYPES)],
            'location' => ['required', 'string', 'min:3', 'max:255'],
            'address' => ['required', 'string', 'min:8', 'max:500'],
            'bedrooms' => ['required', 'integer', 'min:1', 'max:15'],
            'bathrooms' => ['required', 'integer', 'min:1', 'max:15'],
            'area_sqft' => ['nullable', 'integer', 'min:100', 'max:50000'],
            'furnishing' => ['nullable', 'string', 'max:255'],
            'monthly_rent' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'security_deposit' => ['required', 'numeric', 'min:0', 'max:50000000'],
            'status' => ['required', Rule::in(['Available', 'Rented'])],
            'is_featured' => ['nullable', 'boolean'],
            'description' => ['required', 'string', 'min:10'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:80'],
            'images' => ['nullable', 'array', 'max:6'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'preset_image' => ['nullable', 'string', Rule::in($presetPaths)],
            'delete_images' => ['nullable', 'array'],
            'delete_images.*' => ['integer', 'exists:property_images,id'],
        ];
    }
}
