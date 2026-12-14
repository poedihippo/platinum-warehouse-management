<?php

namespace App\Models;

use App\Traits\Models\HasDecimalQty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SalesOrderDetail extends Model
{
    use HasDecimalQty;

    protected $fillable = [
        'sales_order_id',
        'product_unit_id',
        'warehouse_id',
        'qty',
        'multiply_qty',
        'product_multiply_qty',
        'fulfilled_qty',
        'unit_price',
        'discount',
        'tax',
        'total_price',
    ];

    protected $casts = [
        'multiply_qty' => 'integer',
        'product_multiply_qty' => 'integer',
        'fulfilled_qty' => 'integer',
        'unit_price' => 'integer',
        'discount' => 'integer',
        'tax' => 'integer',
        'total_price' => 'integer',
    ];

    protected static function booted()
    {
        static::saving(function ($model) {
            if (isset($model->product_unit)) {
                unset($model->product_unit);
            }
        });
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function salesOrderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_detail_id');
    }

    // kalo ada fitur quantity di DO detail, harus pake hasMany.
    // sementara pake hasOne dulu karena belum handle qty nya. yg penting SO detail masuk ke DO detail
    // ubah validasi DeliveryOrderController@attach()
    // public function deliveryOrderDetails(): HasMany
    // {
    //     return $this->hasMany(DeliveryOrderDetail::class);
    // }

    // public function deliveryOrderDetail(): HasOne
    // {
    //     return $this->hasOne(DeliveryOrderDetail::class);
    // }

    public function deliveryOrderDetails(): HasMany
    {
        return $this->hasMany(DeliveryOrderDetail::class);
    }

    /**
     * Stocks that leave the warehouse for $qty units of this line: each line qty is
     * multiply_qty real stocks (the product multiply on a normal SO, 1 on pameran /
     * marketplace / merged lines whose qty is already in stock units).
     */
    public function stockQty(int|float|null $qty = null): int
    {
        return (int) round(($qty ?? $this->qty) * max(1, (int) $this->multiply_qty));
    }

    /**
     * Whether $qty of this line is a whole number of stocks (qty 1.1 × multiply 4 is not).
     */
    public function isWholeStockQty(int|float $qty): bool
    {
        $multiply = max(1, (int) $this->multiply_qty);
        $stocks = $qty * $multiply;

        return abs($stocks - round($stocks)) <= min(0.49, max(0.000001, $multiply * 0.00005));
    }

    /**
     * Indonesian message for a qty that does not make a whole number of stocks.
     */
    public function wholeStockQtyMessage(int|float $qty, ?string $name = null): string
    {
        $multiply = max(1, (int) $this->multiply_qty);

        return sprintf(
            'Qty %s%s × %d = %s stok, harus bilangan bulat.',
            self::normalizeQty($qty),
            $name ? ' '.$name : '',
            $multiply,
            round($qty * $multiply, 4)
        );
    }

    /**
     * The line qty in Accurate units (stocks ÷ the product multiply snapshot), times
     * $per for bundle component lines, rounded to 4 decimals.
     */
    public function accurateQty(int|float $per = 1): int|float
    {
        $qty = round($this->stockQty() * $per / max(1, (int) $this->product_multiply_qty), 4);

        return floor($qty) == $qty ? (int) $qty : $qty;
    }

    /**
     * Qty typed in BEJO stock units ("Qty as BEJO"): each line qty is one stock.
     */
    public function isQtyInStockUnits(): bool
    {
        return (int) $this->multiply_qty < (int) $this->product_multiply_qty;
    }

    /**
     * The unit price per Accurate unit: a BEJO line's price is per stock, so it is
     * scaled up by the product multiply (Accurate lines keep their unit_price).
     */
    public function accurateUnitPrice(): int|float
    {
        $price = round($this->unit_price * max(1, (int) $this->product_multiply_qty) / max(1, (int) $this->multiply_qty), 2);

        return floor($price) == $price ? (int) $price : $price;
    }

    public function scopeWhereNotFullyFulfilled(Builder $query): Builder
    {
        return $query->whereRaw('sales_order_details.fulfilled_qty < sales_order_details.qty * sales_order_details.multiply_qty');
    }

    public function getScheduledQtyAttribute(): int|float
    {
        return self::normalizeQty($this->deliveryOrderDetails()->sum('qty'));
    }

    public function getRemainingQtyAttribute(): int|float
    {
        return self::normalizeQty($this->qty - $this->deliveryOrderDetails()->sum('qty'));
    }

    public function histories(): MorphMany
    {
        return $this->morphMany(StockHistory::class, 'model');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeHasDeliveryOrder(Builder $query, bool $value = true)
    {
        if ($value) {
            return $query->whereRaw(
                '(SELECT COALESCE(SUM(qty), 0) FROM delivery_order_details WHERE delivery_order_details.sales_order_detail_id = sales_order_details.id) >= sales_order_details.qty'
            );
        }

        return $query->where(function ($q) {
            $q->doesntHave('deliveryOrderDetails')
                ->orWhereRaw(
                    '(SELECT COALESCE(SUM(qty), 0) FROM delivery_order_details WHERE delivery_order_details.sales_order_detail_id = sales_order_details.id) < sales_order_details.qty'
                );
        });
    }
}
