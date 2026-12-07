<?php

declare(strict_types=1);

namespace nodecode\craft\tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use nodecode\craft\exceptions\AuthenticationException;
use nodecode\craft\exceptions\RateLimitException;
use nodecode\craft\models\Settings;
use nodecode\craft\services\ClientService;
use PHPUnit\Framework\TestCase;

final class ClientServiceTest extends TestCase
{
    /**
     * @param list<Response> $responses
     * @param array<int, array<string, mixed>> $history
     */
    private function makeService(array $responses, array &$history, array $settingsConfig = []): ClientService
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));

        $service = new ClientService();
        $service->setSettings(new Settings(array_merge([
            'apiKey' => 'nc_test_secret_123456',
            'baseUrl' => 'https://api.nodecode.ai/v1',
            'defaultModel' => 'nodecode-cyber-v1',
            'maxRetries' => 2,
        ], $settingsConfig)));
        $service->setHttpClient(new GuzzleClient(['handler' => $stack]));
        $service->setSleeper(static function (int $ms): void {
            // No-op in unit tests.
        });

        return $service;
    }

    public function testModelsParsesModelList(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'object' => 'list',
                'data' => [
                    ['id' => 'nodecode-cyber-v1', 'name' => 'Cyber v1'],
                    ['id' => 'nodecode-decide-v1', 'name' => 'Decide v1'],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $models = $service->models();
        $this->assertCount(2, $models);
        $this->assertSame('nodecode-cyber-v1', $models[0]['id']);
        $this->assertSame('GET', $history[0]['request']->getMethod());
        $this->assertSame('https://api.nodecode.ai/v1/models', (string) $history[0]['request']->getUri());
    }

    public function testCompleteSendsOpenAiCompatibleRequestAndParsesUsage(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'chatcmpl-123',
                'model' => 'nodecode-cyber-v1',
                'choices' => [[
                    'index' => 0,
                    'finish_reason' => 'stop',
                    'message' => ['role' => 'assistant', 'content' => 'Zero Data Retention verified.'],
                ]],
                'usage' => [
                    'prompt_tokens' => 42,
                    'completion_tokens' => 7,
                    'total_tokens' => 49,
                    'prompt_tokens_details' => ['cached_tokens' => 30],
                ],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $resp = $service->complete('Verify ZDR', 'Be concise.');
        $this->assertSame('chatcmpl-123', $resp->id);
        $this->assertSame('Zero Data Retention verified.', $resp->content);
        $this->assertSame('stop', $resp->finishReason);
        $this->assertSame(30, $resp->cachedTokens);
        $this->assertSame(49, $resp->totalTokens);

        $sentBody = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('nodecode-cyber-v1', $sentBody['model']);
        $this->assertFalse($sentBody['stream']);
        $this->assertCount(2, $sentBody['messages']);
        $this->assertSame('Bearer nc_test_secret_123456', $history[0]['request']->getHeaderLine('Authorization'));
    }

    public function testDecideTargetsDecideModelWithChoices(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'chatcmpl-decide',
                'model' => 'nodecode-decide-v1',
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => ['role' => 'assistant', 'content' => 'legitimate'],
                ]],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $resp = $service->decide('Review this signup', ['spam', 'legitimate']);
        $this->assertSame('legitimate', $resp->content);

        $sentBody = json_decode((string) $history[0]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('nodecode-decide-v1', $sentBody['model']);
        $this->assertStringContainsString('spam, legitimate', $sentBody['messages'][1]['content']);
    }

    public function testRetriesOnTransient429AndSucceeds(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(429, ['Retry-After' => '1'], json_encode(['error' => ['message' => 'Rate limited']], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'chatcmpl-retry-ok',
                'model' => 'nodecode-cyber-v1',
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => ['role' => 'assistant', 'content' => 'Recovered after retry.'],
                ]],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $resp = $service->complete('Ping');
        $this->assertSame('Recovered after retry.', $resp->content);
        $this->assertCount(2, $history);
    }

    public function testAuthErrorRedactsApiKeyAndDoesNotRetry(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(401, ['Content-Type' => 'application/json'], json_encode([
                'error' => ['message' => 'Invalid key Bearer nc_test_secret_123456'],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        try {
            $service->complete('Ping');
            $this->fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            $this->assertSame(401, $e->statusCode);
            $this->assertStringNotContainsString('nc_test_secret_123456', $e->getMessage());
            $this->assertCount(1, $history);
        }
    }

    public function testExhaustedRateLimitThrowsRateLimitException(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(429, ['Retry-After' => '2'], '{"error":{"message":"Too many requests"}}'),
            new Response(429, ['Retry-After' => '2'], '{"error":{"message":"Too many requests"}}'),
        ], $history, ['maxRetries' => 1]);

        $this->expectException(RateLimitException::class);
        $service->complete('Ping');
    }

    public function testGenerateMetaDescriptionClampsLength(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'id' => 'chatcmpl-meta',
                'model' => 'nodecode-cyber-v1',
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => ['role' => 'assistant', 'content' => str_repeat('word ', 60)],
                ]],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $meta = $service->generateMetaDescription('Long article body', 120);
        $this->assertLessThanOrEqual(120, mb_strlen($meta));
    }

    public function testConnectionReportWorksWithoutLeakingSecret(): void
    {
        $history = [];
        $service = $this->makeService([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [['id' => 'nodecode-cyber-v1']],
            ], JSON_THROW_ON_ERROR)),
        ], $history);

        $report = $service->testConnection();
        $this->assertTrue($report['ok']);
        $this->assertTrue($report['configured']);
        $this->assertSame(1, $report['modelCount']);
        $this->assertSame(['nodecode-cyber-v1'], $report['models']);
    }
}
