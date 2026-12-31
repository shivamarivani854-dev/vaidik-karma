<?php

use App\Models\Order;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

test('the sample data can be created at any hour', function (string $indianTime) {
    Storage::fake('local');
    $this->travelTo(Carbon::parse("2027-01-11 {$indianTime}", 'Asia/Kolkata'));
    $this->seed(DemoSeeder::class);
    expect(Order::count())->toBe(14);
})->with(['00:10', '06:30', '12:00', '16:45', '20:59', '21:30', '23:55']);
