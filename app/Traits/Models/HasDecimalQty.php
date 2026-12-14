<?php

namespace App\Traits\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Order qty is stored as decimal(14,4) (Accurate allows fractions such as 0.25, max 4 decimals). A whole qty is
 * read back as an int so responses keep showing 2 instead of 2.0.
 */
trait HasDecimalQty
{
    public static function normalizeQty(mixed $value): int|float
    {
        $qty = round((float) $value, 4);

        return floor($qty) == $qty ? (int) $qty : $qty;
    }

    protected function qty(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => is_null($value) ? null : self::normalizeQty($value),
        );
    }
}
