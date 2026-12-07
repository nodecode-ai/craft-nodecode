<?php

declare(strict_types=1);

namespace nodecode\craft\tests;

use nodecode\craft\models\Settings;
use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('NODECODE_API_KEY');
        putenv('TEST_NC_KEY');
        parent::tearDown();
    }

    public function testDefaultsValidateCleanly(): void
    {
        $settings = new Settings();
        $this->assertTrue($settings->validate(), implode('; ', $settings->getFirstErrors()));
        $this->assertSame('https://api.nodecode.ai/v1', $settings->resolvedBaseUrl());
        $this->assertSame('nodecode-cyber-v1', $settings->resolvedDefaultModel());
    }

    public function testRejectsPlainHttpOnRemoteHost(): void
    {
        $settings = new Settings([
            'baseUrl' => 'http://api.example.com/v1',
        ]);
        $this->assertFalse($settings->validate());
        $this->assertArrayHasKey('baseUrl', $settings->getErrors());
    }

    public function testAllowsPlainHttpOnLoopbackHost(): void
    {
        $settings = new Settings([
            'baseUrl' => 'http://127.0.0.1:18080/v1',
        ]);
        $this->assertTrue($settings->validate(), implode('; ', $settings->getFirstErrors()));
        $this->assertSame('http://127.0.0.1:18080/v1', $settings->resolvedBaseUrl());
    }

    public function testResolvesEnvironmentVariables(): void
    {
        putenv('TEST_NC_KEY=nc_test_999999999');
        $settings = new Settings([
            'apiKey' => '$TEST_NC_KEY',
        ]);
        $this->assertTrue($settings->isConfigured());
        $this->assertSame('nc_test_999999999', $settings->resolvedApiKey());
    }

    public function testRejectsOutOfRangeNumericBounds(): void
    {
        $settings = new Settings([
            'timeout' => 999,
            'temperature' => 3.5,
            'maxRetries' => 10,
        ]);
        $this->assertFalse($settings->validate());
        $this->assertArrayHasKey('timeout', $settings->getErrors());
        $this->assertArrayHasKey('temperature', $settings->getErrors());
        $this->assertArrayHasKey('maxRetries', $settings->getErrors());
    }
}
