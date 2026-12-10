<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reservation extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const BOOKING_STANDARD = 'standard';

    public const BOOKING_GROUP = 'group';

    public const ARRANGEMENT_PENDING_REVIEW = 'pending_review';

    public const ARRANGEMENT_QUOTATION_PENDING = 'quotation_pending';

    public const ARRANGEMENT_PROPOSED = 'arrangement_proposed';

    public const ARRANGEMENT_CONFIRMED = 'confirmed';

    public const ARRANGEMENT_REJECTED = 'rejected';

    /** @var array<string, list<string>> */
    public const ARRANGEMENT_TRANSITIONS = [
        self::ARRANGEMENT_PENDING_REVIEW => [self::ARRANGEMENT_QUOTATION_PENDING, self::ARRANGEMENT_PROPOSED, self::ARRANGEMENT_REJECTED],
        self::ARRANGEMENT_QUOTATION_PENDING => [self::ARRANGEMENT_PROPOSED, self::ARRANGEMENT_REJECTED],
        self::ARRANGEMENT_PROPOSED => [self::ARRANGEMENT_CONFIRMED, self::ARRANGEMENT_REJECTED],
        self::ARRANGEMENT_CONFIRMED => [],
        self::ARRANGEMENT_REJECTED => [],
    ];

    protected $fillable = [
        'idempotency_key', 'reservation_code', 'customer_name', 'customer_phone', 'customer_email',
        'guest_count', 'reservation_date', 'start_at', 'end_at',
        'restaurant_table_id', 'preferred_area_id', 'package_id', 'special_request',
        'occasion', 'seating_notes',
        'reservation_status', 'booking_type', 'arrangement_status', 'admin_notes',
        'payment_method', 'payment_status',
        'payment_reference', 'paid_at',
        'subtotal', 'total_amount', 'quoted_total', 'is_estimate', 'package_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'reservation_date' => 'date',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'paid_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'quoted_total' => 'decimal:2',
            'is_estimate' => 'boolean',
            'package_snapshot' => 'array',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    public function preferredArea(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'preferred_area_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ReservationTableAllocation::class);
    }

    public function allocatedTables(): BelongsToMany
    {
        return $this->belongsToMany(RestaurantTable::class, 'reservation_table_allocations')
            ->withTimestamps();
    }

    public function isGroup(): bool
    {
        return $this->booking_type === self::BOOKING_GROUP;
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
