<?php

namespace Tests\Feature\Api;

use App\Models\DeliveryOrderDetail;
use App\Models\SalesOrder;
use App\Models\SalesOrderDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithWarehouse;
use Tests\TestCase;

class DecimalQtyTest extends TestCase
{
    use InteractsWithWarehouse;
    use RefreshDatabase;

    private function payload($warehouse, $unit, $reseller, float $qty, ?bool $inStockUnits = null): array
    {
        $item = [
            'product_unit_id' => $unit->id, 'qty' => $qty, 'unit_price' => 10000, 'discount' => 0, 'tax' => 0,
            'total_price' => (int) round(10000 * $qty), 'warehouse_id' => $warehouse->id,
        ];
        if (! is_null($inStockUnits)) {
            $item['is_qty_in_stock_units'] = $inStockUnits;
        }

        return [
            'company' => 'pas', 'type' => 'default', 'reseller_id' => $reseller->id, 'invoice_no' => 'SO-DEC-'.uniqid(),
            'warehouse_id' => $warehouse->id, 'transaction_date' => '2026-12-01 10:00:00',
            'shipment_estimation_datetime' => '2026-12-02 10:00:00', 'shipment_fee' => 0, 'additional_discount' => 0,
            'items' => [$item],
        ];
    }

    private function context(int $multiply): array
    {
        $this->actingAsAdmin();
        $warehouse = $this->makeWarehouse();
        $unit = $this->makeProductUnit(true, ['multiply_qty' => $multiply]);

        return [$warehouse, $unit, $this->makeUser(['type' => 'reseller', 'company' => 'pas']), $this->spu($unit, $warehouse)];
    }

    public function test_accurate_row_takes_a_decimal_qty_and_scans_its_stocks(): void
    {
        [$warehouse, $unit, $reseller, $spu] = $this->context(10);

        $id = $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1.5))->assertStatus(201)->json('data.id');
        $this->getJson("/api/sales-orders/{$id}")->assertOk()->assertJsonPath('data.details.0.qty', 1.5);

        $so = SalesOrder::findOrFail($id)->load('details');
        $detail = $so->details->sole();
        $this->assertSame(1.5, $detail->qty);
        $this->assertSame(15, $detail->stockQty());

        $do = $this->makeDeliveryOrder($so);
        $url = "/api/delivery-orders/{$do->id}/verification/{$do->details->first()->id}";
        $stocks = $this->makeStocks($spu, 16)->all();
        foreach (array_slice($stocks, 0, 15) as $stock) {
            $this->postJson($url, ['stock_id' => $stock->id])->assertStatus(201);
        }
        $this->postJson($url, ['stock_id' => $stocks[15]->id])->assertStatus(400)->assertExactJson(['message' => 'Qty sudah terpenuhi']);

        $this->assertStringContainsString('<QUANTITY>1.5</QUANTITY>', $this->get("/api/sales-orders/{$id}/export-xml")->assertOk()->getContent());
    }

    public function test_qty_must_make_whole_stocks_and_have_at_most_four_decimals(): void
    {
        [$warehouse, $unit, $reseller] = $this->context(4);

        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1.1))
            ->assertStatus(422)->assertExactJson(['message' => 'Qty 1.1 '.$unit->name.' × 4 = 4.4 stok, harus bilangan bulat.']);
        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 0.1))
            ->assertStatus(422)->assertExactJson(['message' => 'Qty 0.1 '.$unit->name.' × 4 = 0.4 stok, harus bilangan bulat.']);
        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1.5))->assertStatus(201);
        $id = $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 0.25))->assertStatus(201)->json('data.id');
        $line = SalesOrderDetail::where('sales_order_id', $id)->sole();
        $this->assertSame([0.25, 1], [$line->qty, $line->stockQty()]);
        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1.12345))
            ->assertStatus(422)->assertJsonValidationErrors('items.0.qty');
        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 0))
            ->assertStatus(422)->assertJsonValidationErrors('items.0.qty');

        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1.5, true))->assertStatus(422);
        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 2, true))->assertStatus(201);
    }

    public function test_whole_qty_is_still_returned_as_an_integer(): void
    {
        [$warehouse, $unit, $reseller] = $this->context(1);

        $id = $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 2))->assertStatus(201)->json('data.id');

        $this->assertStringContainsString('"qty":2,', $this->getJson("/api/sales-orders/{$id}")->assertOk()->getContent());
        $this->assertSame(2, SalesOrderDetail::where('sales_order_id', $id)->sole()->qty);
    }

    public function test_delivery_order_attach_takes_decimal_qty_up_to_the_remaining(): void
    {
        [$warehouse, $unit, $reseller] = $this->context(4);
        $id = $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1.5))->assertStatus(201)->json('data.id');
        $so = SalesOrder::findOrFail($id);
        $detail = $so->details()->sole();
        $emptyDeliveryOrder = fn () => $this->makeDeliveryOrder($so->setRelation('details', collect()));
        $attach = fn ($do, $qty) => $this->postJson("/api/delivery-orders/{$do->id}/attach", ['details' => [['sales_order_detail_id' => $detail->id, 'qty' => $qty]]]);

        $attach($emptyDeliveryOrder(), 0.3)->assertStatus(422);
        $attach($emptyDeliveryOrder(), 0.5)->assertOk();
        $attach($emptyDeliveryOrder(), 1)->assertOk();
        $attach($emptyDeliveryOrder(), 0.1)->assertStatus(422);

        $this->assertSame([0.5, 1], DeliveryOrderDetail::where('sales_order_detail_id', $detail->id)->orderBy('id')->get()->pluck('qty')->all());
        $this->assertSame(0, $detail->fresh()->remaining_qty);
    }

    public function test_invoice_accurate_row_with_a_decimal_qty_needs_its_stocks(): void
    {
        [$warehouse, $unit, , $spu] = $this->context(4);
        $this->makeStocks($spu, 2);
        $payload = [
            'type' => 'default', 'warehouse_id' => $warehouse->id, 'customer_name' => 'Walk In', 'customer_phone' => '0811',
            'transaction_date' => '2026-12-01 10:00:00', 'shipment_estimation_datetime' => '2026-12-01 10:00:00',
            'items' => [['product_unit_id' => $unit->id, 'qty' => 0.5, 'unit_price' => 10000, 'discount' => 0, 'tax' => 0, 'total_price' => 5000, 'is_qty_in_stock_units' => false]],
        ];

        $id = $this->postJson('/api/invoices', $payload)->assertStatus(201)->json('data.id');
        $line = SalesOrderDetail::where('sales_order_id', $id)->sole();
        $this->assertSame([0.5, 2], [$line->qty, $line->stockQty()]);

        $this->postJson('/api/invoices', [...$payload, 'items' => [[...$payload['items'][0], 'qty' => 1, 'total_price' => 10000]]])->assertStatus(422);
    }

    public function test_a_third_rounded_to_four_decimals_counts_as_whole_stocks(): void
    {
        [$warehouse, $unit, $reseller] = $this->context(3);

        $id = $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 1))->assertStatus(201)->json('data.id');
        $so = SalesOrder::findOrFail($id);
        $detail = $so->details()->sole();
        $attach = fn ($qty) => $this->postJson('/api/delivery-orders/'.$this->makeDeliveryOrder($so->setRelation('details', collect()))->id.'/attach', ['details' => [['sales_order_detail_id' => $detail->id, 'qty' => $qty]]]);

        $attach(0.5)->assertStatus(422);
        $attach(0.3333)->assertOk();
        $attach(0.6667)->assertOk();

        $this->assertSame([1, 2], DeliveryOrderDetail::where('sales_order_detail_id', $detail->id)->orderBy('id')->get()
            ->map(fn ($line) => $detail->stockQty($line->qty))->all());
        $this->assertSame(0, $detail->fresh()->remaining_qty);

        $this->postJson('/api/sales-orders', $this->payload($warehouse, $unit, $reseller, 0.3333))->assertStatus(201);
    }
}
