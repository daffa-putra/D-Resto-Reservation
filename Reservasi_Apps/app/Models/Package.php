<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    public const PRICING_INCLUDED = 'included';

    public const PRICING_PER_GUEST = 'per_guest';

    public const PRICING_FLAT_SETUP = 'flat_setup';

    public const PRICING_QUOTATION = 'quotation';

    /** @var list<string> */
    public const PRICING_POLICIES = [
        self::PRICING_INCLUDED,
        self::PRICING_PER_GUEST,
        self::PRICING_FLAT_SETUP,
        self::PRICING_QUOTATION,
    ];

    protected $fillable = [
        'name', 'description', 'price', 'cover_path',
        'min_guests', 'max_guests', 'inclusions', 'is_active',
        'pricing_policy', 'extra_guest_price', 'setup_fee',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'extra_guest_price' => 'decimal:2',
            'setup_fee' => 'decimal:2',
        ];
    }

    public function addons(): HasMany
    {
        return $this->hasMany(PackageAddon::class);
    }

    /**
     * Human guest range: "2 guests" when min == max, else "4–20 guests".
     * Single source for public / step-2 / admin displays.
     */
    public function getGuestRangeAttribute(): string
    {
        if ((int) $this->min_guests === (int) $this->max_guests) {
            return "{$this->max_guests} guests";
        }

        return "{$this->min_guests}–{$this->max_guests} guests";
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
