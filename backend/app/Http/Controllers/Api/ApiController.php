<?php

namespace App\Http\Controllers\Api;

use App\Domain\Shared\Problem;
use App\Models\Cart;
use App\Models\Pandit;
use App\Models\User;
use Illuminate\Http\Request;

abstract class ApiController
{
    protected function user(Request $r): User
    {
        return $r->user();
    }

    protected function pandit(Request $r): Pandit
    {
        return $this->user($r)->pandit ?? throw new Problem('NOT_A_PANDIT', 'Join as a Pandit to use this.', 'इसके लिए पंडित के रूप में जुड़ें।', 403);
    }

    protected function mode(Request $r): string
    {
        return $r->header('X-App-Mode') === 'pandit' && $this->user($r)->pandit ? 'pandit' : 'customer';
    }

    protected function cart(Request $r): Cart
    {
        return Cart::firstOrCreate(['user_id' => $this->user($r)->id, 'mode' => $this->mode($r)]);
    }

    protected function device(Request $r): string
    {
        return substr((string) ($r->header('X-Device-Id') ?: $r->ip()), 0, 100);
    }

    protected function key(Request $r): string
    {
        return $r->header('Idempotency-Key') ?: throw new Problem('IDEMPOTENCY_KEY_REQUIRED', 'The Idempotency-Key header is missing.', '', 400);
    }

    protected function missing(): never
    {
        throw new Problem('NOT_FOUND', 'We could not find this.', 'यह नहीं मिला।', 404);
    }
}
