<?php

namespace App\Domain\Identity;

use App\Domain\Notifications\MessageChannel;
use App\Domain\Shared\Problem;
use App\Models\OtpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class Otp
{
    public static function testCode(): ?string
    {
        return app()->isProduction() ? null : (config('vkk.test_otp') ?: null);
    }

    public static function send(string $phone, string $ip, ?string $device, string $channel = 'whatsapp'): void
    {
        foreach ([["otp:phone:{$phone}", 3, 600], ["otp:ip:{$ip}", app()->isProduction() ? 10 : 200, 3600]] as [$key, $max, $for]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw new Problem('OTP_LIMIT', 'Too many codes requested. Try again in a few minutes.', 'बहुत बार कोड मांगा गया। कुछ मिनट बाद कोशिश करें।', 429, ['retry_after' => RateLimiter::availableIn($key)]);
            }
            RateLimiter::hit($key, $for);
        }
        $code = self::testCode() ?? (string) random_int(100000, 999999);
        OtpRequest::where('phone', $phone)->whereNull('used_at')->update(['used_at' => now()]);
        OtpRequest::create(['phone' => $phone, 'channel' => $channel, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(5), 'ip' => $ip, 'device_id' => $device]);
        app(MessageChannel::class)->send($channel, $phone, 'otp', ['code' => $code]);
    }

    public static function check(string $phone, string $code): void
    {
        $otp = OtpRequest::where('phone', $phone)->whereNull('used_at')->where('expires_at', '>', now())->latest('id')->first();
        if (! $otp || $otp->attempts >= 3) {
            throw new Problem('OTP_EXPIRED', 'This code has expired. Request a new one.', 'यह कोड अब मान्य नहीं है। नया कोड मांगें।');
        }
        $otp->increment('attempts');
        if (! Hash::check($code, $otp->code_hash)) {
            throw new Problem('OTP_WRONG', 'That code is not right. Check it and try again.', 'कोड सही नहीं है। देखकर दोबारा डालें।', 422, ['attempts_left' => 3 - $otp->attempts]);
        }
        $otp->update(['used_at' => now()]);
    }
}
