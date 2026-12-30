<?php

namespace App\Domain\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Razorpay Standard Checkout. Written against the public API; it has not yet run with live keys. */
class RazorpayGateway implements PaymentGateway
{
    private function http(): PendingRequest
    {
        return Http::baseUrl('https://api.razorpay.com/v1')
            ->withBasicAuth(config('vkk.razorpay.key_id'), config('vkk.razorpay.key_secret'))
            ->timeout(15)->throw();
    }

    public function name(): string
    {
        return 'razorpay';
    }

    public function createOrder(int $amountPaise, string $receipt): string
    {
        return $this->http()->post('/orders', ['amount' => $amountPaise, 'currency' => 'INR', 'receipt' => $receipt, 'payment_capture' => 1])->json('id');
    }

    public function signatureIsValid(string $providerOrderId, string $paymentId, string $signature): bool
    {
        return hash_equals(hash_hmac('sha256', "{$providerOrderId}|{$paymentId}", config('vkk.razorpay.key_secret')), $signature);
    }

    public function webhookIsValid(string $body, string $signature): bool
    {
        return hash_equals(hash_hmac('sha256', $body, (string) config('vkk.razorpay.webhook_secret')), $signature);
    }

    public function capturedPayment(string $providerOrderId): ?array
    {
        $hit = collect($this->http()->get("/orders/{$providerOrderId}/payments")->json('items'))->firstWhere('status', 'captured');

        return $hit ? ['id' => $hit['id'], 'amount' => $hit['amount'], 'method' => $hit['method'] ?? null] : null;
    }

    public function refund(string $paymentId, int $amountPaise): string
    {
        return $this->http()->post("/payments/{$paymentId}/refund", ['amount' => $amountPaise])->json('id');
    }

    public function clientConfig(): array
    {
        return ['provider' => 'razorpay', 'key_id' => config('vkk.razorpay.key_id')];
    }
}
