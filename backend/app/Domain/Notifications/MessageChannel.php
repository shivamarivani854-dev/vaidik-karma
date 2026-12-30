<?php

namespace App\Domain\Notifications;

/** WhatsApp, SMS and push go through this. Swap LogChannel for a real provider to go live. */
interface MessageChannel
{
    public function send(string $channel, string $phone, string $template, array $data): void;
}
