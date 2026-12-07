<?php

declare(strict_types=1);

namespace nodecode\craft\exceptions;

class RateLimitException extends NodecodeException
{
    public function __construct(
        string $message,
        int $statusCode = 429,
        public readonly ?int $retryAfterSeconds = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
