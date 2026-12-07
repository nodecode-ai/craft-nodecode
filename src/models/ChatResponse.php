<?php

declare(strict_types=1);

namespace nodecode\craft\models;

/**
 * Immutable chat completion response returned by the Nodecode OpenAI-compatible API.
 */
final class ChatResponse
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $model,
        public readonly string $content,
        public readonly ?string $finishReason,
        public readonly int $promptTokens,
        public readonly int $cachedTokens,
        public readonly int $completionTokens,
        public readonly int $totalTokens,
        public readonly array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $choices = is_array($payload['choices'] ?? null) ? $payload['choices'] : [];
        $first = is_array($choices[0] ?? null) ? $choices[0] : [];
        $message = is_array($first['message'] ?? null) ? $first['message'] : [];

        $content = $message['content'] ?? '';
        if (!is_string($content)) {
            $content = '';
        }

        $finishReason = isset($first['finish_reason']) && is_string($first['finish_reason'])
            ? $first['finish_reason']
            : null;

        $usage = is_array($payload['usage'] ?? null) ? $payload['usage'] : [];
        $promptDetails = is_array($usage['prompt_tokens_details'] ?? null)
            ? $usage['prompt_tokens_details']
            : [];

        return new self(
            id: is_string($payload['id'] ?? null) ? $payload['id'] : '',
            model: is_string($payload['model'] ?? null) ? $payload['model'] : '',
            content: $content,
            finishReason: $finishReason,
            promptTokens: (int) ($usage['prompt_tokens'] ?? 0),
            cachedTokens: (int) ($promptDetails['cached_tokens'] ?? 0),
            completionTokens: (int) ($usage['completion_tokens'] ?? 0),
            totalTokens: (int) ($usage['total_tokens'] ?? 0),
            raw: $payload,
        );
    }
}
