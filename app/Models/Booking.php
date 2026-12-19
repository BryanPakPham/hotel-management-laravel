<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $table = 'bookings';

    protected $fillable = [
        'booking_code',
        'user_id',
        'created_by',
        'guest_name',
        'guest_phone',
        'guest_email',
        'note',
        'check_in_date',
        'check_out_date',
        'num_adults',
        'num_children',
        'status',
        'total_amount',
        'deposit_amount',
        'cancel_reason',
        'cancelled_at',
        'coupon_id',
        'coupon_code',
        'discount_amount',
    ];

    // Hai cột DATE chỉ lưu ngày, kể cả trên SQLite.
    public function setCheckInDateAttribute($value): void
    {
        $this->attributes['check_in_date'] = $this->asDateTime($value)->toDateString();
    }

    public function setCheckOutDateAttribute($value): void
    {
        $this->attributes['check_out_date'] = $this->asDateTime($value)->toDateString();
    }

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'check_out_date' => 'date',
            'cancelled_at' => 'datetime',
            'num_adults' => 'integer',
            'num_children' => 'integer',
            'total_amount' => 'decimal:2',
            'deposit_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookingRooms(): HasMany
    {
        return $this->hasMany(BookingRoom::class, 'booking_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'booking_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }
}