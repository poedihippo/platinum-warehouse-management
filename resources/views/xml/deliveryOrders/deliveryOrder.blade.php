<?xml version="1.0"?>
<NMEXML EximID="120" BranchCode="780239574" ACCOUNTANTCOPYID="">
    <TRANSACTIONS OnError="CONTINUE">
        <DELIVERYORDER operation="Add" REQUESTID="1">
            <TRANSACTIONID>00001</TRANSACTIONID>
            @php
                $keyId = 1;
                $SOSEQ = 0;
            @endphp
            @foreach ($deliveryOrder->details ?? [] as $detail)
                @php
                    $hasRelation = false;
                    $productUnit = $detail->salesOrderDetail?->productUnit;
                    $baseUnit = null;
                    $relations = collect();
                    if($productUnit && $productUnit->refer) {
                        $relations = $productUnit->relations;
                        $baseUnit = $productUnit->refer;
                        $hasRelation = true;

                        $productUnit->price = $baseUnit->price;
                    }

                    $mainKeyId = $keyId;
                    $warehouseCode = $detail->salesOrderDetail?->warehouse?->code;
                    $SONumber = $detail->salesOrderDetail?->salesOrder?->invoice_no;
                    $SODetailQty = $detail->salesOrderDetail?->accurateQty() ?? 0;

                    $unitPrice = $detail->salesOrderDetail?->accurateUnitPrice() ?? $productUnit?->price ?? 0;
                @endphp
                <ITEMLINE operation="Add">
                    <KeyID>{{ $keyId++ }}</KeyID>
                    <ITEMNO>{{ $productUnit?->code }}</ITEMNO>
                    <QUANTITY>{{ $SODetailQty }}</QUANTITY>
                    <ITEMUNIT>{{ $productUnit?->uom?->name }}</ITEMUNIT>
                    <UNITRATIO>1</UNITRATIO>
                    <ITEMRESERVED1 />
                    <ITEMRESERVED2 />
                    <ITEMRESERVED3 />
                    <ITEMRESERVED4 />
                    <ITEMRESERVED5 />
                    <ITEMRESERVED6 />
                    <ITEMRESERVED7 />
                    <ITEMRESERVED8 />
                    <ITEMRESERVED9 />
                    <ITEMRESERVED10 />
                    <ITEMOVDESC>{{ $productUnit?->name }}</ITEMOVDESC>
                    <UNITPRICE>{{ $unitPrice }}</UNITPRICE>
                    <ITEMDISCPC />
                    @if ($detail->salesOrderDetail && $detail->salesOrderDetail->tax > 0)
                        <TAXCODES>T</TAXCODES>
                    @else
                        <TAXCODES />
                    @endif
                    <GROUPSEQ />
                    <SOSEQ>{{ $SOSEQ++ }}</SOSEQ>
                    <BRUTOUNITPRICE>{{ $unitPrice }}</BRUTOUNITPRICE>
                    @if(!$baseUnit)
                        <WAREHOUSEID>{{ $warehouseCode }}</WAREHOUSEID>
                    @endif
                    <QTYCONTROL>0</QTYCONTROL>
                    <DOSEQ />
                    <SOID>{{ $SONumber }}</SOID>
                    <DOID />
                </ITEMLINE>
                 @if($hasRelation)
                    @foreach ($relations ?? [] as $relation)
                    <ITEMLINE operation="Add">
                        <KeyID>{{ $keyId++ }}</KeyID>
                        <ITEMNO>{{ $relation->relatedProductUnit?->code }}</ITEMNO>
                        <QUANTITY>{{ $detail->salesOrderDetail->accurateQty($relation->qty) }}</QUANTITY>
                        <ITEMUNIT>{{ $relation->relatedProductUnit?->uom?->name }}</ITEMUNIT>
                        <UNITRATIO>1</UNITRATIO>
                        <ITEMRESERVED1 />
                        <ITEMRESERVED2 />
                        <ITEMRESERVED3 />
                        <ITEMRESERVED4 />
                        <ITEMRESERVED5 />
                        <ITEMRESERVED6 />
                        <ITEMRESERVED7 />
                        <ITEMRESERVED8 />
                        <ITEMRESERVED9 />
                        <ITEMRESERVED10 />
                        <ITEMOVDESC>{{ $relation->relatedProductUnit?->name }}</ITEMOVDESC>
                        <UNITPRICE>0</UNITPRICE>
                        <ITEMDISCPC />
                        <TAXCODES />
                        <GROUPSEQ>{{ $mainKeyId }}</GROUPSEQ>
                        <SOSEQ>{{ $SOSEQ++ }}</SOSEQ>
                        <BRUTOUNITPRICE>0</BRUTOUNITPRICE>
                        <WAREHOUSEID>{{ $warehouseCode }}</WAREHOUSEID>
                        <QTYCONTROL>0</QTYCONTROL>
                        <DOSEQ />
                        <SOID>{{ $SONumber }}</SOID>
                        <DOID />
                    </ITEMLINE>
                    @endforeach
                    @if($baseUnit)
                    <ITEMLINE operation="Add">
                        <KeyID>{{ $keyId++ }}</KeyID>
                        <ITEMNO>{{ $baseUnit->code }}</ITEMNO>
                        <QUANTITY>{{ $detail->salesOrderDetail->accurateQty($productUnit->refer_qty) }}</QUANTITY>
                        <ITEMUNIT>{{ $baseUnit->uom?->name }}</ITEMUNIT>
                        <UNITRATIO>1</UNITRATIO>
                        <ITEMRESERVED1 />
                        <ITEMRESERVED2 />
                        <ITEMRESERVED3 />
                        <ITEMRESERVED4 />
                        <ITEMRESERVED5 />
                        <ITEMRESERVED6 />
                        <ITEMRESERVED7 />
                        <ITEMRESERVED8 />
                        <ITEMRESERVED9 />
                        <ITEMRESERVED10 />
                        <ITEMOVDESC>{{ $baseUnit->name }}</ITEMOVDESC>
                        <UNITPRICE>0</UNITPRICE>
                        <ITEMDISCPC />
                        <TAXCODES />
                        <GROUPSEQ>{{ $mainKeyId }}</GROUPSEQ>
                        <SOSEQ>{{ $SOSEQ++ }}</SOSEQ>
                        <BRUTOUNITPRICE>0</BRUTOUNITPRICE>
                        <WAREHOUSEID>{{ $warehouseCode }}</WAREHOUSEID>
                        <QTYCONTROL>0</QTYCONTROL>
                        <DOSEQ />
                        <SOID>{{ $SONumber }}</SOID>
                        <DOID />
                    </ITEMLINE>
                    @endif
                @endif
            @endforeach
            <INVOICENO>{{ $deliveryOrder->invoice_no }}</INVOICENO>
            <INVOICEDATE>{{ date('Y-m-d', strtotime($deliveryOrder->transaction_date)) }}</INVOICEDATE>
            <INVOICEAMOUNT>0</INVOICEAMOUNT>
            <PURCHASEORDERNO />
            <WAREHOUSEID>{{ $deliveryOrder->warehouse?->code }}</WAREHOUSEID>
            <DESCRIPTION>
                {{ !empty($deliveryOrder->description) ? $deliveryOrder->description : '#Barang yang sudah dibeli tidak dapat dikembalikan. Terimakasih' }}
            </DESCRIPTION>
            <SHIPDATE>{{ date('Y-m-d', strtotime($deliveryOrder->shipment_estimation_datetime)) }}</SHIPDATE>
            <DELIVERYORDER />
            <CUSTOMERID>{{ $deliveryOrder->reseller?->code }}</CUSTOMERID>
            <SHIPTO1>{{ $deliveryOrder->reseller?->name }}</SHIPTO1>
            <SHIPTO2>{{ $deliveryOrder->reseller?->tax_address }}</SHIPTO2>
            <SHIPTO3>{{ $deliveryOrder->reseller?->city ?? '' }}</SHIPTO3>
            <SHIPTO4>{{ $deliveryOrder->reseller?->province ?? '' }}</SHIPTO4>
            <SHIPTO5>{{ $deliveryOrder->reseller?->country ?? '' }}</SHIPTO5>
            <CURRENCYNAME>IDR</CURRENCYNAME>
            <AUTOMATICINSERTGROUPING />
        </DELIVERYORDER>
    </TRANSACTIONS>
</NMEXML>
