<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingRequest extends Model
{
    protected $fillable = [
        'reference_no',
        'user_id',
        'property_id',
        'customer_name',
        'email',
        'mobile',
        'move_in_date',
        'rental_duration',
        'message',
        'status',
        'admin_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'move_in_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class);
    }

    public static function generateReferenceNo(): string
    {
        $year = date('Y');
        do {
            $ref = 'RN-' . $year . '-' . random_int(1000, 9999);
        } while (self::where('reference_no', $ref)->exists());

        return $ref;
    }
}
