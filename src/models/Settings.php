<?php

declare(strict_types=1);

namespace nodecode\craft\models;

use Craft;
use craft\base\Model;
use craft\behaviors\EnvAttributeParserBehavior;
use craft\helpers\App;

/**
 * Plugin settings for Nodecode AI.
 */
class Settings extends Model
{
    public const DEFAULT_BASE_URL = 'https://api.nodecode.ai/v1';
    public const DEFAULT_MODEL = 'nodecode-cyber-v1';
    public const DECIDE_MODEL = 'nodecode-decide-v1';

    /** @var string API key or Craft env var reference (e.g. $NODECODE_API_KEY). */
    public string $apiKey = '$NODECODE_API_KEY';

    /** @var string Base URL for the OpenAI-compatible Nodecode API. */
    public string $baseUrl = self::DEFAULT_BASE_URL;

    /** @var string Default model ID for chat and completion calls. */
    public string $defaultModel = self::DEFAULT_MODEL;

    /** @var int Request timeout in seconds. */
    public int $timeout = 60;

    /** @var int Default max completion tokens. */
    public int $maxTokens = 1024;

    /** @var float Default sampling temperature. */
    public float $temperature = 0.2;

    /** @var int Maximum automatic retries on transient HTTP 429/502/503/504 responses. */
    public int $maxRetries = 2;

    public function behaviors(): array
    {
        if (Craft::$app === null) {
            return [];
        }

        return [
            'parser' => [
                'class' => EnvAttributeParserBehavior::class,
                'attributes' => ['apiKey', 'baseUrl', 'defaultModel'],
            ],
        ];
    }

    protected function defineRules(): array
    {
        return [
            [['baseUrl', 'defaultModel'], 'required'],
            [['apiKey', 'baseUrl', 'defaultModel'], 'string'],
            ['baseUrl', 'validateBaseUrl'],
            ['defaultModel', 'match', 'pattern' => '/^[A-Za-z0-9._:\/\-]{1,128}$/'],
            ['timeout', 'integer', 'min' => 1, 'max' => 300],
            ['maxTokens', 'integer', 'min' => 1, 'max' => 131072],
            ['temperature', 'number', 'min' => 0, 'max' => 2],
            ['maxRetries', 'integer', 'min' => 0, 'max' => 5],
        ];
    }

    public function validateBaseUrl(string $attribute): void
    {
        $resolved = $this->resolvedBaseUrl();
        if ($resolved === '') {
            $this->addError($attribute, 'Base URL cannot be empty.');
            return;
        }

        $parts = parse_url($resolved);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            $this->addError($attribute, 'Base URL must be a valid absolute URL.');
            return;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        $isLoopback = in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true);

        if ($scheme === 'https') {
            return;
        }

        if ($scheme === 'http' && $isLoopback) {
            return;
        }

        $this->addError($attribute, 'Base URL must use HTTPS for non-loopback hosts.');
    }

    public function resolvedApiKey(): string
    {
        $parsed = trim((string) App::parseEnv($this->apiKey));
        if ($parsed !== '' && !str_starts_with($parsed, '$')) {
            return $parsed;
        }

        $env = getenv('NODECODE_API_KEY');
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }

        return '';
    }

    public function resolvedBaseUrl(): string
    {
        $parsed = trim((string) App::parseEnv($this->baseUrl));
        if ($parsed === '' || str_starts_with($parsed, '$')) {
            $parsed = self::DEFAULT_BASE_URL;
        }

        return rtrim($parsed, '/');
    }

    public function resolvedDefaultModel(): string
    {
        $parsed = trim((string) App::parseEnv($this->defaultModel));
        if ($parsed === '' || str_starts_with($parsed, '$')) {
            return self::DEFAULT_MODEL;
        }

        return $parsed;
    }

    public function isConfigured(): bool
    {
        return $this->resolvedApiKey() !== '';
    }
}
