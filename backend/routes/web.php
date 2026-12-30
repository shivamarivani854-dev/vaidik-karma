<?php

use App\Domain\Shared\Money;
use App\Http\Present;
use App\Models\Invoice;
use App\Models\PanditList;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// The link a Pandit shares. WhatsApp reads the tags for its preview card; people go on to the app.
Route::get('/l/{code}', function (string $code) {
    $list = PanditList::where('code', strtoupper($code))->with('pandit', 'puja', 'items.variant')->firstOrFail();
    $total = $list->items->sum(fn ($i) => $i->qty * ($i->variant?->price_paise ?? 0));

    return view('share-list', ['list' => $list, 'total' => Money::format($total), 'url' => rtrim(config('vkk.web_app_url'), '/').'/list/'.$list->code]);
})->name('share');

Route::get('/invoice/{invoice}', function (Invoice $invoice) {
    $order = $invoice->order->load('items', 'attribution.pandit');

    return view('invoice', ['invoice' => $invoice, 'order' => $order, 'rows' => Present::invoiceRows($order), 'company' => config('vkk.company')]);
})->middleware('signed')->name('invoice');
