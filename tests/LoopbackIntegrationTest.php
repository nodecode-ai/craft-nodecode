<?php

declare(strict_types=1);

namespace nodecode\craft\tests;

use nodecode\craft\models\Settings;
use nodecode\craft\services\ClientService;
use PHPUnit\Framework\TestCase;

final class LoopbackIntegrationTest extends TestCase
{
    /** @var resource|null */
    private $serverProcess = null;
    private int $port = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($sock === false) {
            $this->markTestSkipped("Cannot bind loopback port: {$errstr}");
        }
        $name = stream_socket_get_name($sock, false);
        fclose($sock);
        $this->port = (int) explode(':', (string) $name)[1];

        $router = __DIR__ . '/mock-server.php';
        $cmd = sprintf('%s -S 127.0.0.1:%d %s', escapeshellarg(PHP_BINARY), $this->port, escapeshellarg($router));
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            $this->markTestSkipped('Could not start PHP built-in loopback server.');
        }
        $this->serverProcess = $proc;

        $deadline = microtime(true) + 3.0;
        while (microtime(true) < $deadline) {
            $conn = @fsockopen('127.0.0.1', $this->port, $e, $s, 0.2);
            if (is_resource($conn)) {
                fclose($conn);
                return;
            }
            usleep(50_000);
        }

        $this->markTestSkipped('Loopback server did not become ready in time.');
    }

    protected function tearDown(): void
    {
        if (is_resource($this->serverProcess)) {
            proc_terminate($this->serverProcess);
            proc_close($this->serverProcess);
            $this->serverProcess = null;
        }
        parent::tearDown();
    }

    public function testLiveHttpRoundTripAgainstLoopbackServer(): void
    {
        $service = new ClientService();
        $service->setSettings(new Settings([
            'apiKey' => 'nc_loopback_token',
            'baseUrl' => "http://127.0.0.1:{$this->port}/v1",
            'defaultModel' => 'nodecode-cyber-v1',
        ]));

        $check = $service->testConnection();
        $this->assertTrue($check['ok']);
        $this->assertSame(['nodecode-cyber-v1', 'nodecode-decide-v1'], $check['models']);

        $resp = $service->complete('Hello Craft CMS 5');
        $this->assertSame('Loopback ok for nodecode-cyber-v1', $resp->content);
    }
}
