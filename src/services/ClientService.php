<?php

declare(strict_types=1);

namespace nodecode\craft\services;

use Craft;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use nodecode\craft\exceptions\AuthenticationException;
use nodecode\craft\exceptions\NodecodeException;
use nodecode\craft\exceptions\RateLimitException;
use nodecode\craft\exceptions\TransportException;
use nodecode\craft\helpers\Redactor;
use nodecode\craft\models\ChatResponse;
use nodecode\craft\models\Settings;
use nodecode\craft\Plugin;
use yii\base\Component;

/**
 * Craft service wrapping the Nodecode OpenAI-compatible AI API (Cyber v1 and Decide v1).
 *
 * Strictly Zero Data Retention: never logs prompt bodies or responses, never sends telemetry,
 * and strips API keys from all raised errors.
 */
class ClientService extends Component
{
    private ?Settings $settingsOverride = null;
    private ?ClientInterface $httpClient = null;
    /** @var callable|null */
    private $sleeper = null;

    public function setSettings(?Settings $settings): void
    {
        $this->settingsOverride = $settings;
    }

    public function setHttpClient(?ClientInterface $httpClient): void
    {
        $this->httpClient = $httpClient;
    }

    public function setSleeper(?callable $sleeper): void
    {
        $this->sleeper = $sleeper;
    }

    public function getSettings(): Settings
    {
        if ($this->settingsOverride !== null) {
            return $this->settingsOverride;
        }

        $plugin = Plugin::getInstance();
        if ($plugin !== null) {
            /** @var Settings $settings */
            $settings = $plugin->getSettings();
            return $settings;
        }

        return new Settings();
    }

    /**
     * List models exposed by the configured Nodecode API endpoint.
     *
     * @return list<array<string, mixed>>
     */
    public function models(): array
    {
        $payload = $this->request('GET', '/models', null, false);
        $data = $payload['data'] ?? [];
        if (!is_array($data)) {
            return [];
        }

        $models = [];
        foreach ($data as $item) {
            if (is_array($item)) {
                $models[] = $item;
            }
        }

        return $models;
    }

    /**
     * Execute an OpenAI-compatible chat completion request.
     *
     * @param list<array{role: string, content: string}> $messages
     * @param array<string, mixed> $options
     */
    public function chat(array $messages, array $options = []): ChatResponse
    {
        if ($messages === []) {
            throw new NodecodeException('Messages array cannot be empty.');
        }

        $settings = $this->getSettings();
        $body = array_merge([
            'model' => $settings->resolvedDefaultModel(),
            'messages' => array_values($messages),
            'max_tokens' => $settings->maxTokens,
            'temperature' => $settings->temperature,
            'stream' => false,
        ], $options);

        // Enforce non-streaming response decoding for this synchronous helper.
        $body['stream'] = false;

        $payload = $this->request('POST', '/chat/completions', $body, true);

        return ChatResponse::fromArray($payload);
    }

    /**
     * Convenience wrapper for single-turn prompt completion.
     *
     * @param array<string, mixed> $options
     */
    public function complete(string $prompt, ?string $systemPrompt = null, array $options = []): ChatResponse
    {
        $messages = [];
        if ($systemPrompt !== null && trim($systemPrompt) !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        return $this->chat($messages, $options);
    }

    /**
     * Run a classification or structured decision request using Nodecode Decide v1 by default.
     *
     * @param list<string> $choices
     * @param array<string, mixed> $options
     */
    public function decide(string $prompt, array $choices = [], array $options = []): ChatResponse
    {
        $userPrompt = $prompt;
        if ($choices !== []) {
            $userPrompt .= "

Respond with exactly one of the following options: " . implode(', ', $choices) . '.';
        }

        $merged = array_merge([
            'model' => Settings::DECIDE_MODEL,
            'temperature' => 0.0,
        ], $options);

        return $this->complete(
            $userPrompt,
            'You are a concise decision classifier. Return only the best decision.',
            $merged,
        );
    }

    /**
     * Summarize Craft CMS entry content into a concise plain-text summary.
     *
     * @param array<string, mixed> $options
     */
    public function summarize(string $text, int $maxSentences = 3, array $options = []): string
    {
        $maxSentences = max(1, min(10, $maxSentences));
        $response = $this->complete(
            $text,
            "Summarize the provided content in at most {$maxSentences} crisp plain-text sentences. Return only the summary.",
            $options,
        );

        return trim($response->content);
    }

    /**
     * Generate a concise SEO meta description from Craft entry content.
     *
     * @param array<string, mixed> $options
     */
    public function generateMetaDescription(string $content, int $maxChars = 155, array $options = []): string
    {
        $maxChars = max(50, min(320, $maxChars));
        $response = $this->complete(
            $content,
            "Write a single plain-text meta description under {$maxChars} characters with no quotation marks or markdown.",
            $options,
        );

        $text = trim(preg_replace('/\s+/', ' ', $response->content) ?? '');
        if (mb_strlen($text) > $maxChars) {
            $text = rtrim(mb_substr($text, 0, $maxChars - 1)) . '.';
        }

        return $text;
    }

    /**
     * Check live reachability against the configured Nodecode API endpoint without leaking secrets.
     *
     * @return array{ok: bool, baseUrl: string, configured: bool, modelCount: int, models: list<string>, error: ?string}
     */
    public function testConnection(): array
    {
        $settings = $this->getSettings();
        $baseUrl = $settings->resolvedBaseUrl();
        $configured = $settings->isConfigured();

        try {
            $models = $this->models();
            $ids = [];
            foreach ($models as $m) {
                if (isset($m['id']) && is_string($m['id'])) {
                    $ids[] = $m['id'];
                }
            }

            return [
                'ok' => true,
                'baseUrl' => $baseUrl,
                'configured' => $configured,
                'modelCount' => count($ids),
                'models' => $ids,
                'error' => null,
            ];
        } catch (NodecodeException $e) {
            return [
                'ok' => false,
                'baseUrl' => $baseUrl,
                'configured' => $configured,
                'modelCount' => 0,
                'models' => [],
                'error' => Redactor::sanitize($e->getMessage(), $settings->resolvedApiKey()),
            ];
        }
    }

    /**
     * @param array<string, mixed>|null $jsonBody
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $jsonBody, bool $requireAuth): array
    {
        $settings = $this->getSettings();
        if (!$settings->validate()) {
            $errors = $settings->getFirstErrors();
            throw new NodecodeException('Invalid Nodecode settings: ' . implode('; ', $errors));
        }

        $apiKey = $settings->resolvedApiKey();
        if ($requireAuth && $apiKey === '') {
            throw new AuthenticationException('Nodecode API key is not configured. Set NODECODE_API_KEY or configure the plugin settings.', 401);
        }

        $url = $settings->resolvedBaseUrl() . '/' . ltrim($path, '/');
        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'nodecode-ai-craft-nodecode/1.0.0',
        ];
        if ($apiKey !== '') {
            $headers['Authorization'] = 'Bearer ' . $apiKey;
        }
        if ($jsonBody !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        $client = $this->resolveHttpClient($settings);
        $maxAttempts = max(1, $settings->maxRetries + 1);
        $lastException = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $options = [
                    'headers' => $headers,
                    'timeout' => $settings->timeout,
                    'http_errors' => false,
                ];
                if ($jsonBody !== null) {
                    $options['json'] = $jsonBody;
                }

                $response = $client->request($method, $url, $options);
                $status = $response->getStatusCode();
                $rawBody = (string) $response->getBody();

                if ($status >= 200 && $status < 300) {
                    $decoded = json_decode($rawBody, true);
                    if (!is_array($decoded)) {
                        throw new TransportException('Nodecode API returned invalid JSON payload.', $status);
                    }
                    return $decoded;
                }

                $errorMsg = $this->extractErrorMessage($rawBody, $status, $apiKey);

                if ($status === 401 || $status === 403) {
                    throw new AuthenticationException($errorMsg, $status);
                }

                if ($status === 429) {
                    $retryAfter = $this->parseRetryAfter($response->getHeaderLine('Retry-After'));
                    $lastException = new RateLimitException($errorMsg, 429, $retryAfter);
                    if ($attempt < $maxAttempts) {
                        $this->sleepMs($retryAfter !== null ? $retryAfter * 1000 : (250 * (2 ** ($attempt - 1))));
                        continue;
                    }
                    throw $lastException;
                }

                if (in_array($status, [502, 503, 504], true)) {
                    $lastException = new TransportException($errorMsg, $status);
                    if ($attempt < $maxAttempts) {
                        $this->sleepMs(250 * (2 ** ($attempt - 1)));
                        continue;
                    }
                    throw $lastException;
                }

                throw new NodecodeException($errorMsg, $status);
            } catch (AuthenticationException $e) {
                throw $e;
            } catch (RateLimitException $e) {
                throw $e;
            } catch (RequestException | GuzzleException $e) {
                $msg = Redactor::sanitize('Nodecode HTTP request failed: ' . $e->getMessage(), $apiKey);
                $lastException = new TransportException($msg, (int) $e->getCode(), $e);
                if ($attempt < $maxAttempts) {
                    $this->sleepMs(250 * (2 ** ($attempt - 1)));
                    continue;
                }
                throw $lastException;
            }
        }

        throw $lastException ?? new TransportException('Nodecode request failed after retries.');
    }

    private function resolveHttpClient(Settings $settings): ClientInterface
    {
        if ($this->httpClient !== null) {
            return $this->httpClient;
        }

        if (class_exists(Craft::class) && Craft::$app !== null && method_exists(Craft::class, 'createGuzzleClient')) {
            return Craft::createGuzzleClient([
                'timeout' => $settings->timeout,
            ]);
        }

        return new GuzzleClient([
            'timeout' => $settings->timeout,
        ]);
    }

    private function extractErrorMessage(string $rawBody, int $status, string $apiKey): string
    {
        $decoded = json_decode($rawBody, true);
        if (is_array($decoded)) {
            if (is_array($decoded['error'] ?? null) && is_string($decoded['error']['message'] ?? null)) {
                return Redactor::sanitize($decoded['error']['message'], $apiKey);
            }
            if (is_string($decoded['message'] ?? null)) {
                return Redactor::sanitize($decoded['message'], $apiKey);
            }
        }

        return Redactor::sanitize("Nodecode API returned HTTP {$status}.", $apiKey);
    }

    private function parseRetryAfter(string $header): ?int
    {
        $trimmed = trim($header);
        if ($trimmed === '' || !ctype_digit($trimmed)) {
            return null;
        }

        return max(0, min(60, (int) $trimmed));
    }

    private function sleepMs(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        if ($this->sleeper !== null) {
            ($this->sleeper)($milliseconds);
            return;
        }

        usleep($milliseconds * 1000);
    }
}
