<?php

declare(strict_types=1);

namespace nodecode\craft\exceptions;

use RuntimeException;

class NodecodeException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
