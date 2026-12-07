<?php

declare(strict_types=1);

namespace nodecode\craft\utilities;

use Craft;
use craft\base\Utility;
use nodecode\craft\helpers\Redactor;
use nodecode\craft\Plugin;

/**
 * Control Panel utility displaying Nodecode AI configuration and live connection diagnostics.
 */
class NodecodeUtility extends Utility
{
    public static function displayName(): string
    {
        return Craft::t('nodecode', 'Nodecode AI');
    }

    public static function id(): string
    {
        return 'nodecode-ai';
    }

    public static function iconPath(): ?string
    {
        $plugin = Plugin::getInstance();
        return $plugin ? $plugin->getBasePath() . DIRECTORY_SEPARATOR . 'icon.svg' : null;
    }

    public static function contentHtml(): string
    {
        $plugin = Plugin::getInstance();
        $settings = $plugin?->getSettings();

        return Craft::$app->getView()->renderTemplate('nodecode/_utility', [
            'baseUrl' => $settings ? $settings->resolvedBaseUrl() : 'https://api.nodecode.ai/v1',
            'defaultModel' => $settings ? $settings->resolvedDefaultModel() : 'nodecode-cyber-v1',
            'configured' => $settings ? $settings->isConfigured() : false,
            'maskedKey' => $settings ? Redactor::maskKey($settings->apiKey) : 'Not configured',
            'timeout' => $settings ? $settings->timeout : 60,
        ]);
    }
}
