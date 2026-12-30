<?php

namespace App\Domain\Payments;

interface PaymentGateway
{
    public function name(): string;

    /** Create the provider's order and return its id. */
    public function createOrder(int $amountPaise, string $receipt): string;

    public function signatureIsValid(string $providerOrderId, string $paymentId, string $signature): bool;

    public function webhookIsValid(string $body, string $signature): bool;

    /** @return array{id: string, amount: int, method: ?string}|null the captured payment, if there is one */
    public function capturedPayment(string $providerOrderId): ?array;

    /** Returns the provider's refund id. */
    public function refund(string $paymentId, int $amountPaise): string;

    /** What the app needs to open the payment screen. */
    public function clientConfig(): array;
}
