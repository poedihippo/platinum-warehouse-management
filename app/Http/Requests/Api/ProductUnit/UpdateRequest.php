<?php

namespace App\Http\Requests\Api\ProductUnit;

use App\Traits\Requests\RequestToBoolean;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    use RequestToBoolean;

    /**
     * Prepare inputs for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        $data = [
            'is_generate_qr' => isset($this->is_generate_qr) ? $this->toBoolean($this->is_generate_qr) : null,
            'is_ppn' => isset($this->is_ppn) ? $this->toBoolean($this->is_ppn) : null,
            'is_auto_stock' => isset($this->is_auto_stock) ? $this->toBoolean($this->is_auto_stock) : null,
            // 'is_auto_tempel' => $this->toBoolean($this->is_auto_tempel ?? 1),
        ];

        // if ($this->is_auto_stock) {
        // // $data['is_auto_stock'] = $this->toBoolean($this->is_auto_stock);
        // }

        $this->merge($data);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'code' => ['required', 'unique:product_units,code,' . $this->product_unit?->id],
            'sku' => ['required', 'unique:product_units,sku,' . $this->product_unit?->id],
            'uom_id' => ['required', 'exists:uoms,id'],
            'name' => ['required'],
            // 'description' => ['required'],
            'product_id' => ['required'],
            'price' => ['required'],
            'is_generate_qr' => ['required', 'boolean'],
            // 'is_auto_tempel' => 'nullable|boolean',
            'is_ppn' => ['required', 'boolean'],
            'is_auto_stock' => ['required', 'boolean'],
            'multiply_qty' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }
}
