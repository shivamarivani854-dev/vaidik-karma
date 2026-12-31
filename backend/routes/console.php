<?php

use App\Domain\Orders\OrderFlow;
use App\Domain\Pandits\Pandits;
use App\Domain\Payments\Payments;
use App\Domain\Points\Points;
use App\Domain\Quotes\Quotes;
use App\Models\Admin;
use App\Models\Lead;
use App\Models\ListUpload;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Schedule::call(fn () => Payments::reconcile())->everyFifteenMinutes()->name('payments:reconcile')->withoutOverlapping();
Schedule::call(fn () => OrderFlow::cancelUnpaid())->everyFiveMinutes()->name('orders:cancel-unpaid')->withoutOverlapping();
Schedule::call(fn () => OrderFlow::completeDue())->hourly()->name('orders:complete')->withoutOverlapping();
Schedule::call(fn () => Quotes::expire())->everyFiveMinutes()->name('quotes:expire');
Schedule::call(fn () => Points::expire())->dailyAt('02:00')->name('points:expire');
Schedule::call(function () {
    if ($bad = Points::mismatches()) {
        Log::critical('Points wallets do not match the ledger', $bad);
    }
})->dailyAt('02:30')->name('points:check');
Schedule::call(fn () => Pandits::reviewTiers())->monthlyOn(1, '03:00')->timezone('Asia/Kolkata')->name('pandits:tiers');
Schedule::call(function () {
    // Privacy: birth details go after 12 months, list photos 90 days after the quote closes.
    Lead::where('created_at', '<=', now()->subYear())->whereNotNull('details')->update(['details' => null]);
    ListUpload::whereIn('status', ['accepted', 'rejected', 'expired'])->where('updated_at', '<=', now()->subDays(90))->get()->each(function (ListUpload $u) {
        Storage::disk('local')->delete($u->files);
        $u->update(['files' => []]);
    });
})->dailyAt('03:30')->name('privacy:clean');

Artisan::command('vkk:make-admin {email} {name} {--role=super_admin}', function (string $email, string $name) {
    $password = $this->secret('Password (at least 12 characters)');
    if (strlen((string) $password) < 12) {
        return $this->error('Use at least 12 characters.');
    }
    Admin::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password])->syncRoles([$this->option('role')]);
    $this->info("{$email} can now sign in.");
})->purpose('Create or reset a staff login');

Artisan::command('vkk:serve {--port=8000}', function () {
    // The address other devices on the same Wi-Fi can use. Nothing is sent: it only asks which network card would be used.
    $s = @stream_socket_client('udp://192.0.2.1:53');
    $ip = $s ? strtok((string) stream_socket_get_name($s, false), ':') : null;
    $port = $this->option('port');
    $this->newLine();
    $this->info('Admin on this computer:  http://localhost:'.$port.'/admin');
    $this->info('Address for the phone:   '.($ip ? $ip.($port === '8000' ? '' : ':'.$port) : 'not found, look up the IP address of this computer'));
    $this->newLine();
    $this->call('serve', ['--host' => '0.0.0.0', '--port' => $port]);
})->purpose('Start the backend so a phone on the same Wi-Fi can use it');
