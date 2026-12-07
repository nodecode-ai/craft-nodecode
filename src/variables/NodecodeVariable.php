<?php

declare(strict_types=1);

namespace nodecode\craft\variables;

use nodecode\craft\models\ChatResponse;
use nodecode\craft\Plugin;

/**
 * Twig template variable exposed as `craft.nodecode`.
 */
class NodecodeVariable
{
    public function isConfigured(): bool
    {
        return Plugin::getInstance()?->getSettings()->isConfigured() ?? false;
    }

    public function defaultModel(): string
    {
        return Plugin::getInstance()?->getSettings()->resolvedDefaultModel() ?? 'nodecode-cyber-v1';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function models(): array
    {
        return Plugin::getInstance()?->getClient()->models() ?? [];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function complete(string $prompt, ?string $systemPrompt = null, array $options = []): ?ChatResponse
    {
        return Plugin::getInstance()?->getClient()->complete($prompt, $systemPrompt, $options);
    }

    /**
     * @param array<string, mixed> $options
     */
    public function summarize(string $text, int $maxSentences = 3, array $options = []): string
    {
        return Plugin::getInstance()?->getClient()->summarize($text, $maxSentences, $options) ?? '';
    }

    /**
     * @param array<string, mixed> $options
     */
    public function generateMetaDescription(string $content, int $maxChars = 155, array $options = []): string
    {
        return Plugin::getInstance()?->getClient()->generateMetaDescription($content, $maxChars, $options) ?? '';
    }

    /**
     * @param list<string> $choices
     * @param array<string, mixed> $options
     */
    public function decide(string $prompt, array $choices = [], array $options = []): ?ChatResponse
    {
        return Plugin::getInstance()?->getClient()->decide($prompt, $choices, $options);
    }
}
