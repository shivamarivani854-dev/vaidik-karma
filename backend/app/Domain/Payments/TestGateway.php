<?php

namespace App\Domain\Payments;

use Illuminate\Support\Str;

/** Stands in for Razorpay during development. No money moves. */
class TestGateway implements PaymentGateway
{
    private function secret(): string
    {
        return hash('sha256', 'test-gateway'.config('app.key'));
    }

    public function name(): string
    {
        return 'test';
    }

    public function createOrder(int $amountPaise, string $receipt): string
    {
        return 'test_order_'.Str::random(14);
    }

    public function sign(string $orderId, string $paymentId): string
    {
        return hash_hmac('sha256', "{$orderId}|{$paymentId}", $this->secret());
    }

    public function signatureIsValid(string $providerOrderId, string $paymentId, string $signature): bool
    {
        return hash_equals($this->sign($providerOrderId, $paymentId), $signature);
    }

    public function webhookIsValid(string $body, string $signature): bool
    {
        return hash_equals(hash_hmac('sha256', $body, $this->secret()), $signature);
    }

    public function webhookSignature(string $body): string
    {
        return hash_hmac('sha256', $body, $this->secret());
    }

    public function capturedPayment(string $providerOrderId): ?array
    {
        return null;
    }

    public function refund(string $paymentId, int $amountPaise): string
    {
        return 'test_refund_'.Str::random(12);
    }

    public function clientConfig(): array
    {
        return ['provider' => 'test'];
    }
}
