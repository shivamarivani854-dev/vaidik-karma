<?php

namespace App\Domain\Notifications;

use Illuminate\Support\Facades\DB;

/** Development only: records that a message would have gone out. Never writes the OTP or the full number. */
class LogChannel implements MessageChannel
{
    public function send(string $channel, string $phone, string $template, array $data): void
    {
        DB::table('message_log')->insert(['channel' => $channel, 'template' => $template, 'recipient_masked' => substr($phone, 0, 5).'xxxxx'.substr($phone, -3), 'status' => 'logged', 'created_at' => now(), 'updated_at' => now()]);
    }
}
