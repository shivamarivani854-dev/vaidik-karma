<?php

use App\Domain\Quotes\ListReader;
use App\Models\Product;
use App\Models\ProductVariant;

test('common misspellings still find the item', function (string $typed, string $name) {
    $r = $this->getJson('/api/v1/products?q='.urlencode($typed))->assertOk();
    expect($r->json('items.0.name_en'))->toBe($name)->and($r->json('close_match'))->toBeTrue();
})->with([['agarbathi', 'Agarbatti, mogra'], ['naryal', 'Coconut with husk'], ['gee', 'Desi cow ghee'], ['shehad', 'Honey'], ['haldhi', 'Haldi powder'], ['नारीयल', 'Coconut with husk']]);

test('a word that is not sold finds nothing', function () {
    expect($this->getJson('/api/v1/products?q=television')->json('items'))->toBe([]);
});

test('the shop front shows every category', function () {
    $r = $this->getJson('/api/v1/shelves')->assertOk()->json();
    expect(array_sum(array_column($r, 'count')))->toBe(Product::where('is_active', true)->count())->and(max(array_map(fn ($c) => count($c['products']), $r)))->toBe(4);
});

test('a typed list becomes catalog lines with the right size and quantity', function (string $line, ?string $sku, int $qty) {
    $r = ListReader::read($line)[0];
    expect($r['variant_id'] ? ProductVariant::find($r['variant_id'])->sku : null)->toBe($sku)->and($r['qty'])->toBe($qty)->and($r['raw_text'])->toBe($line);
})->with([
    ['रोली - 100 ग्राम', 'ROLI-2', 1], ['कलावा - 5 गोला', 'MAULI-2', 1], ['चावल - सवा किलो', 'AKSHAT-3', 1], ['सुपारी - 11 नग', 'SUPARI-2', 1], ['नारियल - 2', 'NARIYAL-2', 1], ['देसी घी - आधा किलो', 'GHEE-2', 1],
    ['आम की लकड़ी - 5 किलो', 'SAMIDHA-2', 1], ['हवन सामग्री - 1 किलो', 'HAVANSAMAGRI-2', 1], ['पान के पत्ते - 11', 'PAAN-2', 1], ['गेंदे की माला - 5', 'MALA-2', 1], ['लाल कपड़ा - सवा मीटर', 'LALKAPDA-1', 1],
    ['तांबे का कलश - 1', 'KALASH-2', 1], ['पंचमेवा - 1 पाव', 'MEWA-2', 1], ['ghee 2 kg', 'GHEE-3', 2], ['supari 25', 'SUPARI-2', 3], ['टेलीविज़न', null, 1], ['पीली सरसों - 50 ग्राम', null, 1],
]);
