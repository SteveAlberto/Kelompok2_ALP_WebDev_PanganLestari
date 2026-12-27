<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DomainException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        string $message,
        private readonly int $statusCode = 400,
        private readonly array $meta = [],
    ) {
        parent::__construct($message, $statusCode);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function meta(): array
    {
        return $this->meta;
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        $payload = [
            'status' => 'error',
            'error_code' => $this->errorCode,
            'message' => $this->getMessage(),
        ];

        if ($this->meta !== []) {
            $payload['meta'] = $this->meta;
        }

        return response()->json($payload, $this->statusCode);
    }
}
