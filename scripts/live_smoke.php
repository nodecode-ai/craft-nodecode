<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/tests/bootstrap.php';

use nodecode\craft\models\Settings;
use nodecode\craft\services\ClientService;

$service = new ClientService();
$service->setSettings(new Settings([
    'apiKey' => '',
    'baseUrl' => Settings::DEFAULT_BASE_URL,
]));

$result = $service->testConnection();
if (!$result['ok']) {
    fwrite(STDERR, "LIVE SMOKE FAILED: {$result['error']}
");
    exit(1);
}

echo "LIVE SMOKE OK: {$result['baseUrl']} models=" . implode(',', $result['models']) . "
";
