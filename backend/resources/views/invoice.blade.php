@php use App\Domain\Shared\Money; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice {{ $invoice->number }}</title>
<style>
body{font:14px/1.5 "Noto Sans Devanagari",Mukta,system-ui,sans-serif;color:#17251F;max-width:800px;margin:0 auto;padding:32px 20px}
h1{font-size:22px;margin:0 0 4px}header,.two{display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap}.two{margin:24px 0}
table{width:100%;border-collapse:collapse}th,td{padding:8px 6px;border-bottom:1px solid #D5DFD9;text-align:right;vertical-align:top}th:first-child,td:first-child{text-align:left}
.sum{margin-left:auto;width:300px;margin-top:16px}.sum td{border:0;padding:4px 6px}.sum tr:last-child td{border-top:2px solid #17251F;font-weight:700;font-size:16px}
small{color:#4C5C55}button{background:#0E4A38;color:#fff;border:0;padding:10px 18px;border-radius:8px;font:inherit}@media print{button{display:none}}
</style>
</head>
<body>
<header><div><h1>Tax invoice</h1>{{ $invoice->number }}<br>{{ $invoice->created_at->timezone('Asia/Kolkata')->format('d M Y') }}</div>
<div><strong>{{ $company['legal_name'] }}</strong><br>{{ $company['address'] }}<br>GSTIN: {{ $company['gstin'] ?: 'to be added' }}<br>FSSAI: {{ $company['fssai'] ?: 'to be added' }}</div></header>
<div class="two"><div><strong>Deliver to</strong><br>{{ $order->address_snapshot['contact_name'] }}<br>{{ $order->address_snapshot['house'] }}, {{ $order->address_snapshot['street_area'] }}<br>{{ $order->address_snapshot['landmark'] }}, {{ $order->address_snapshot['city'] }} {{ $order->address_snapshot['pincode'] }}</div>
<div><strong>Order</strong> {{ $order->public_no }}<br>{{ $order->isCod() ? 'Cash on delivery' : 'Paid online' }}</div></div>
<table><thead><tr><th>Item</th><th>HSN</th><th>Qty</th><th>Price</th><th>Discount</th><th>GST</th><th>Amount</th></tr></thead><tbody>
@foreach ($rows as $i)
<tr><td>{{ $i['name_en'] }}<br><small>{{ $i['name_hi'] }} {{ $i['label_en'] }}</small></td><td>{{ $i['hsn_code'] }}</td><td>{{ $i['qty'] }}</td><td>{{ Money::format($i['unit_price_paise']) }}</td><td>{{ Money::format($i['discount_paise']) }}</td><td>{{ $i['gst_rate_bp'] / 100 }}%<br><small>{{ Money::format($i['tax_paise']) }}</small></td><td>{{ Money::format($i['line_total_paise']) }}</td></tr>
@endforeach
</tbody></table>
<table class="sum">
<tr><td>Items</td><td>{{ Money::format(array_sum(array_column($rows, 'line_total_paise'))) }}</td></tr>
<tr><td>Delivery</td><td>{{ Money::format($order->delivery_fee_paise) }}</td></tr>
@if ($order->cod_fee_paise)<tr><td>Cash on delivery charge</td><td>{{ Money::format($order->cod_fee_paise) }}</td></tr>@endif
@if ($order->points_paise)<tr><td>Paid with points</td><td>-{{ Money::format($order->points_paise) }}</td></tr>@endif
<tr><td>Total</td><td>{{ Money::format($invoice->amount_paise) }}</td></tr></table>
<p><small>Prices include GST. Pandit discount: {{ Money::format($order->discount_paise) }}.</small></p>
<button onclick="print()">Print or save as PDF</button>
</body>
</html>
