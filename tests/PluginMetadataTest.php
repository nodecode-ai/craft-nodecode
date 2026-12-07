<?php

declare(strict_types=1);

namespace nodecode\craft\tests;

use nodecode\craft\Plugin;
use nodecode\craft\services\ClientService;
use nodecode\craft\utilities\NodecodeUtility;
use nodecode\craft\variables\NodecodeVariable;
use PHPUnit\Framework\TestCase;

final class PluginMetadataTest extends TestCase
{
    public function testPluginConfigRegistersClientService(): void
    {
        $config = Plugin::config();
        $this->assertSame(ClientService::class, $config['components']['client'] ?? null);
    }

    public function testUtilityMetadataAndTwigVariableDefaults(): void
    {
        $this->assertSame('nodecode-ai', NodecodeUtility::id());

        $var = new NodecodeVariable();
        $this->assertFalse($var->isConfigured());
        $this->assertSame('nodecode-cyber-v1', $var->defaultModel());
    }

    public function testComposerAndIconMeetCraftPluginStoreRequirements(): void
    {
        $root = dirname(__DIR__);
        $composer = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('craft-plugin', $composer['type']);
        $this->assertSame('MIT', $composer['license']);
        $this->assertSame('nodecode', $composer['extra']['handle']);
        $this->assertSame('Nodecode AI', $composer['extra']['name']);
        $this->assertSame(Plugin::class, $composer['extra']['class']);
        $this->assertSame('^5.0.0', $composer['require']['craftcms/cms']);

        $svgPath = $root . '/src/icon.svg';
        $this->assertFileExists($svgPath);
        $svg = (string) file_get_contents($svgPath);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('viewBox="0 0 128 128"', $svg);
    }
}
