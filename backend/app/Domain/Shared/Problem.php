<?php

namespace App\Domain\Shared;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** A business rule said no. Becomes an RFC 9457 problem response with a code the app can act on. */
class Problem extends RuntimeException
{
    public function __construct(
        public readonly string $problemCode,
        string $en,
        public readonly string $hi = '',
        public readonly int $status = 422,
        public readonly array $extra = [],
    ) {
        parent::__construct($en);
    }

    public function render($request): JsonResponse
    {
        $hindi = str_starts_with((string) $request->header('Accept-Language'), 'hi') && $this->hi;

        return response()->json([
            'type' => 'about:blank',
            'title' => $hindi ? $this->hi : $this->getMessage(),
            'status' => $this->status,
            'code' => $this->problemCode,
            ...$this->extra,
        ], $this->status, ['Content-Type' => 'application/problem+json']);
    }

    public function report(): bool
    {
        return true; // expected, so it is not logged as an error
    }
}
