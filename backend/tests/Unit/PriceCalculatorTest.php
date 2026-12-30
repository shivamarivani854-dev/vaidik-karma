<?php

use App\Domain\Pricing\PriceCalculator as P;
use App\Domain\Shared\Money;
use App\Domain\Shared\Rules;

$line = fn (int $rupees, int $qty = 1, int $d = 1000, int $p = 500) => ['qty' => $qty, 'price_paise' => $rupees * 100, 'mrp_paise' => $rupees * 100, 'discount_bp' => $d, 'points_bp' => $p];

test('the worked example in the plan: ₹800 kit, 10% off, 5% points, ₹40 delivery', function () use ($line) {
    $r = P::calculate([$line(800)], ['has_pandit' => true, 'delivery_fee_paise' => 4000], Rules::DEFAULTS);
    expect($r['discount_paise'])->toBe(8000)->and($r['points_earned'])->toBe(36)->and($r['total_paise'])->toBe(76000);
});

test('without a Pandit there is no discount and no points', function () use ($line) {
    $r = P::calculate([$line(800)], [], Rules::DEFAULTS);
    expect($r['discount_paise'])->toBe(0)->and($r['points_earned'])->toBe(0);
});

test('the discount needs ₹299 of items', function () use ($line) {
    expect(P::calculate([$line(298)], ['has_pandit' => true], Rules::DEFAULTS)['discount_paise'])->toBe(0)
        ->and(P::calculate([$line(299)], ['has_pandit' => true], Rules::DEFAULTS)['discount_paise'])->toBe(2990);
});

test('the discount stops at ₹300 and is shared across lines without losing a paisa', function () use ($line) {
    $r = P::calculate([$line(3333), $line(777), $line(1111)], ['has_pandit' => true], Rules::DEFAULTS);
    expect($r['discount_paise'])->toBe(30000)->and($r['discount_capped'])->toBeTrue()->and(array_sum(array_column($r['lines'], 'discount_paise')))->toBe(30000);
});

test('low-margin lines keep their own rates', function () use ($line) {
    $r = P::calculate([$line(500), $line(500, 1, 0, 100)], ['has_pandit' => true], Rules::DEFAULTS);
    expect($r['lines'][1]['discount_paise'])->toBe(0)->and($r['points_earned'])->toBe(27); // 5% of 450 + 1% of 500 = 27.5
});

test('delivery is free above the limit, and the limit uses the price before discount', function () use ($line) {
    $o = ['has_pandit' => true, 'delivery_fee_paise' => 4000, 'free_above_paise' => 79900];
    expect(P::calculate([$line(799)], $o, Rules::DEFAULTS)['delivery_fee_paise'])->toBe(0)->and(P::calculate([$line(798)], $o, Rules::DEFAULTS)['delivery_fee_paise'])->toBe(4000);
});

test('points pay for items, never for delivery or the COD charge', function () use ($line) {
    $r = P::calculate([$line(200)], ['delivery_fee_paise' => 4000, 'cod' => true, 'points_to_use' => 9999], Rules::DEFAULTS);
    expect($r['points_paise'])->toBe(20000)->and($r['total_paise'])->toBe(6000);
});

test('GST is taken out of the price, not added', fn () => expect(P::taxInside(10500, 500))->toBe(500));

test('rupees use Indian grouping', function () {
    expect(Money::format(12345600))->toBe('₹1,23,456')->and(Money::format(99950))->toBe('₹999.50')->and(Money::format(100000000))->toBe('₹10,00,000');
});
