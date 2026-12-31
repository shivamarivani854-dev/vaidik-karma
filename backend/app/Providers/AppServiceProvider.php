<?php

namespace App\Providers;

use App\Domain\Notifications\LogChannel;
use App\Domain\Notifications\MessageChannel;
use App\Domain\Payments\PaymentGateway;
use App\Domain\Payments\RazorpayGateway;
use App\Domain\Payments\TestGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function () {
            if (config('vkk.payment_driver') === 'razorpay') {
                return new RazorpayGateway;
            }
            if ($this->app->isProduction()) {
                throw new RuntimeException('The test payment gateway cannot run in production. Set VKK_PAYMENT_DRIVER=razorpay.');
            }

            return new TestGateway;
        });
        $this->app->singleton(MessageChannel::class, LogChannel::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(false);
        // On a developer's computer, photos must load from whatever address the phone or browser used.
        if ($this->app->isLocal() && ! $this->app->runningInConsole()) {
            config(['filesystems.disks.public.url' => request()->getSchemeAndHttpHost().'/storage']);
        }
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id ?: $r->ip()));
    }
}
