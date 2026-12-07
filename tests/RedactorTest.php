<?php

declare(strict_types=1);

namespace nodecode\craft\tests;

use nodecode\craft\helpers\Redactor;
use PHPUnit\Framework\TestCase;

final class RedactorTest extends TestCase
{
    public function testSanitizeRedactsExplicitKeyAndBearerAndPrefixedTokens(): void
    {
        $raw = 'Auth failed for Bearer secret_token_12345 and key nc_live_abcdefgh123456 and my-secret-key';
        $clean = Redactor::sanitize($raw, 'my-secret-key');

        $this->assertStringNotContainsString('secret_token_12345', $clean);
        $this->assertStringNotContainsString('nc_live_abcdefgh123456', $clean);
        $this->assertStringNotContainsString('my-secret-key', $clean);
        $this->assertStringContainsString('Bearer [REDACTED]', $clean);
    }

    public function testMaskKeyHandlesEmptyEnvAndRawKeys(): void
    {
        $this->assertSame('Not configured', Redactor::maskKey(null));
        $this->assertSame('Not configured', Redactor::maskKey('   '));
        $this->assertSame('Environment variable ($NODECODE_API_KEY)', Redactor::maskKey('$NODECODE_API_KEY'));
        $this->assertSame('nc_1*********wxyz', Redactor::maskKey('nc_1234567890wxyz'));
    }
}
