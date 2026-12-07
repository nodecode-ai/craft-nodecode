<?php

declare(strict_types=1);

namespace nodecode\craft\helpers;

/**
 * Strips API keys and bearer tokens before errors or diagnostics are logged or returned.
 */
final class Redactor
{
    public static function sanitize(string $text, ?string $apiKey = null): string
    {
        $sanitized = $text;

        if ($apiKey !== null && $apiKey !== '') {
            $sanitized = str_replace($apiKey, '[REDACTED]', $sanitized);
        }

        $sanitized = (string) preg_replace('/Bearer\s+[A-Za-z0-9._\-+\/=]+/i', 'Bearer [REDACTED]', $sanitized);
        $sanitized = (string) preg_replace('/\b(nc|sk)_[A-Za-z0-9_\-]{8,}\b/', '[REDACTED]', $sanitized);

        return $sanitized;
    }

    public static function maskKey(?string $apiKey): string
    {
        if ($apiKey === null || trim($apiKey) === '') {
            return 'Not configured';
        }

        $trimmed = trim($apiKey);
        if (str_starts_with($trimmed, '$')) {
            return 'Environment variable (' . $trimmed . ')';
        }

        $len = strlen($trimmed);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return substr($trimmed, 0, 4) . str_repeat('*', max(4, $len - 8)) . substr($trimmed, -4);
    }
}
