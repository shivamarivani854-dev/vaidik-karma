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

    $app = rtrim(config('vkk.web_app_url'), '/');
    // Opened on a phone while testing: "localhost" would be the phone itself, so offer the app instead.
    $web = str_contains($app, '//localhost') && ! in_array(request()->getHost(), ['localhost', '127.0.0.1'], true) ? null : $app.'/list/'.$list->code;

    return view('share-list', ['list' => $list, 'total' => Money::format($total), 'web' => $web, 'open' => $web ?? 'vaidikkarma://list/'.$list->code]);
})->name('share');

Route::get('/invoice/{invoice}', function (Invoice $invoice) {
    $order = $invoice->order->load('items', 'attribution.pandit');

    return view('invoice', ['invoice' => $invoice, 'order' => $order, 'rows' => Present::invoiceRows($order), 'company' => config('vkk.company')]);
})->middleware('signed')->name('invoice');
