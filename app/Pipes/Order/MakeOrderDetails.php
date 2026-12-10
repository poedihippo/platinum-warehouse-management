<?php

namespace App\Pipes\Order;

use App\Exceptions\ApiResponseException;
use App\Models\ProductUnit;
use App\Models\SalesOrder;
use App\Models\SalesOrderDetail;
use App\Models\StockProductUnit;

class MakeOrderDetails
{
    public function handle(SalesOrder $salesOrder, \Closure $next)
    {
        $rawSoruce = $salesOrder->raw_source;
        $items = collect($rawSoruce['items']);

        $productUnits = ProductUnit::withTrashed()->whereIn('id', $items->pluck('product_unit_id'))
            ->with('product', fn ($q) => $q->select('id', 'name', 'product_brand_id', 'product_category_id')
                ->with([
                    'productBrand' => fn ($q) => $q->select('id', 'name'),
                    'productCategory' => fn ($q) => $q->select('id', 'name'),
                ]))->get()->keyBy('id');

        $isQtyInStockUnits = $salesOrder->isQtyInStockUnits();

        $salesOrderDetails = $items->map(function ($item) use ($productUnits, $salesOrder, $isQtyInStockUnits) {
            $productUnit = $productUnits[$item['product_unit_id']];
            $productMultiplyQty = max(1, (int) ($productUnit->multiply_qty ?? 1));

            $orderDetail = new SalesOrderDetail;
            $orderDetail->product_unit_id = $productUnit->id;
            $orderDetail->qty = empty($item['qty']) ? 1 : SalesOrderDetail::normalizeQty($item['qty']);
            if ($salesOrder->keep_item_multiply_qty && ! empty($item['multiply_qty'])) {
                $orderDetail->multiply_qty = (int) $item['multiply_qty'];
                $orderDetail->product_multiply_qty = (int) ($item['product_multiply_qty'] ?? $productMultiplyQty);
            } else {
                $inStockUnits = isset($item['is_qty_in_stock_units'])
                    ? filter_var($item['is_qty_in_stock_units'], FILTER_VALIDATE_BOOLEAN)
                    : $isQtyInStockUnits;
                $orderDetail->multiply_qty = $inStockUnits ? 1 : $productMultiplyQty;
                $orderDetail->product_multiply_qty = $productMultiplyQty;
            }

            if (! $orderDetail->isWholeStockQty($orderDetail->qty)) {
                throw new ApiResponseException($orderDetail->wholeStockQtyMessage($orderDetail->qty, $productUnit->name), 422);
            }
            $orderDetail->unit_price = empty($item['unit_price']) ? ($productUnit->price ?? 0) : (int) $item['unit_price'];
            $orderDetail->discount = empty($item['discount']) ? 0 : (int) $item['discount'];
            $orderDetail->tax = isset($item['tax']) && $item['tax'] == 1 ? 11 : 0;
            $orderDetail->total_price = empty($item['total_price']) ? 0 : (int) $item['total_price'];
            $orderDetail->warehouse_id = empty($item['warehouse_id']) ? null : $item['warehouse_id'];

            if (! empty($orderDetail->warehouse_id)) {
                $stock = 0;
                if ($productUnit->is_generate_qr) {
                    $stock = StockProductUnit::where('product_unit_id', $productUnit->id)
                        ->where('warehouse_id', $orderDetail->warehouse_id)
                        ->withCount(['stocks' => fn ($q) => $q->whereAvailableStock()->whereNull('description')])
                        ->first(['id'])?->stocks_count ?? 0;
                } else {
                    $stock = StockProductUnit::where('product_unit_id', $productUnit->id)
                        ->where('warehouse_id', $orderDetail->warehouse_id)
                        ->first(['qty'])?->qty ?? 0;
                }

                $productUnit->stock = $stock;
            }
            $orderDetail->product_unit = $productUnit;

            return $orderDetail;
        });

        $salesOrder->details = $salesOrderDetails;
        $salesOrder->price = $salesOrder->details->sum('total_price') ?? 0;

        return $next($salesOrder);
    }
}
