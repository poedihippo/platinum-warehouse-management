<?php

namespace App\Http\Requests\Api\DeliveryOrder;

use App\Models\DeliveryOrderDetail;
use App\Models\SalesOrderDetail;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class DetailUpdateRequest extends FormRequest
{
    public function rules()
    {
        return [
            'qty' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,4',
                function ($attribute, $value, Closure $fail) {
                    $deliveryOrderDetailId = $this->route('deliveryOrderDetail');
                    $deliveryOrderDetail = DeliveryOrderDetail::find($deliveryOrderDetailId);

                    if (! $deliveryOrderDetail) {
                        return;
                    }

                    $salesOrderDetail = $deliveryOrderDetail->salesOrderDetail;

                    $alreadyScheduled = DeliveryOrderDetail::where('sales_order_detail_id', $salesOrderDetail->id)
                        ->where('id', '!=', $deliveryOrderDetail->id)
                        ->sum('qty');

                    $remaining = SalesOrderDetail::normalizeQty($salesOrderDetail->qty - $alreadyScheduled);

                    if (round((float) $value, 4) > $remaining) {
                        $fail("Qty melebihi sisa yang tersedia. Sisa: {$remaining}, diminta: {$value}.");

                        return;
                    }

                    if (! $salesOrderDetail->isWholeStockQty((float) $value)) {
                        $fail($salesOrderDetail->wholeStockQtyMessage((float) $value));
                    }
                },
            ],
        ];
    }

    public function messages()
    {
        return [
            'qty.required' => 'Qty wajib diisi.',
            'qty.gt' => 'Qty harus lebih dari 0.',
        ];
    }
}
