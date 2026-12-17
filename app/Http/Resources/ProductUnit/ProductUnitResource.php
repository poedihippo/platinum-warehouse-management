<?php

namespace App\Http\Resources\ProductUnit;

use App\Http\Resources\DefaultResource;
use App\Http\Resources\Product\ProductResource;
use App\Http\Resources\Uom\UomResource;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductUnitResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'refer_id' => $this->refer_id,
            'refer_qty' => $this->refer_qty,
            'multiply_qty' => (int) ($this->multiply_qty ?? 1),
            'name' => $this->name,
            'price' => $this->price,
            'points_per_unit' => (int) ($this->points_per_unit ?? 0),
            // 'description' => $this->description,
            'code' => $this->code,
            'sku' => $this->sku,
            'is_generate_qr' => $this->is_generate_qr,
            // 'is_auto_tempel' => $this->is_auto_tempel,
            'is_ppn' => $this->is_ppn,
            'is_auto_stock' => $this->is_auto_stock,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            // 'uom' => new UomResource($this->uom),
            // 'product' => new ProductResource($this->product),
            'uom' => new UomResource($this->whenLoaded('uom')),
            'product' => new ProductResource($this->whenLoaded('product')),
            'relations' => DefaultResource::collection($this->whenLoaded('relations')),
            'refer' => $this->refer,
        ];
    }
}
