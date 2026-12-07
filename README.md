# Nodecode AI for Craft CMS 5

MIT-licensed Craft CMS 5 plugin integrating the [Nodecode Cyber v1](https://nodecode.ai/cyber) and Decide v1 OpenAI-compatible AI API with architectural [Zero Data Retention](https://nodecode.ai/zero-data-retention).

Built by Foresight Labs (based in the EU, GDPR-aligned). This plugin sends zero telemetry, logs zero prompt or response payloads, and strips API keys from all raised errors.

## Requirements

- Craft CMS `5.0.0` or later
- PHP `8.2` or later

## Installation

Install with Composer and enable the plugin:

```bash
composer require nodecode-ai/craft-nodecode
php craft plugin/install nodecode
```

Set your API key in `.env`:

```dotenv
NODECODE_API_KEY=your-nodecode-api-key
```

Create an API key and read the API reference in the [Nodecode Cyber v1 documentation](https://nodecode.ai/docs/cyber).

## Configuration

Configure the plugin in the Craft Control Panel under **Settings -> Plugins -> Nodecode AI**, or via `config/nodecode.php`:

```php
<?php

return [
    'apiKey' => '$NODECODE_API_KEY',
    'baseUrl' => 'https://api.nodecode.ai/v1',
    'defaultModel' => 'nodecode-cyber-v1',
    'timeout' => 60,
    'maxTokens' => 1024,
    'temperature' => 0.2,
    'maxRetries' => 2,
];
```

HTTPS is enforced for all non-loopback `baseUrl` values.

## Usage

### PHP Service

```php
use nodecode\craft\Plugin;

$client = Plugin::getInstance()->getClient();

// Single-turn completion with Cyber v1
$response = $client->complete(
    'Summarize this security advisory in two sentences.',
    'You are a concise technical editor.'
);
$text = $response->content;

// Multi-turn chat
$chat = $client->chat([
    ['role' => 'system', 'content' => 'Return valid JSON only.'],
    ['role' => 'user', 'content' => 'Extract key tags from this entry.'],
]);

// Classification / structured decision with Decide v1
$decision = $client->decide(
    'Is this comment spam or legitimate?',
    ['spam', 'legitimate']
);

// Content helpers
$summary = $client->summarize($entry->body, 3);
$metaDescription = $client->generateMetaDescription($entry->body, 155);

// Available models
$models = $client->models();
```

### Twig Variable

```twig
{% if craft.nodecode.isConfigured() %}
    {% set summary = craft.nodecode.summarize(entry.body, 2) %}
    {% set metaDesc = craft.nodecode.generateMetaDescription(entry.body, 155) %}
{% endif %}
```

### Control Panel Utility

Navigate to **Utilities -> Nodecode AI** in the Craft Control Panel to verify configuration state and test live connectivity against the configured endpoint.

### Craft CLI Commands

```bash
php craft nodecode/default/check
php craft nodecode/default/models
php craft nodecode/default/chat "Summarize Craft CMS 5 entry types."
php craft nodecode/default/decide "Classify this ticket: billing, bug, feature"
```

## Privacy and Security

- Zero prompt logging or telemetry inside the plugin.
- API keys (`$NODECODE_API_KEY`, `Bearer` tokens, `nc_*` keys) are redacted from exception messages and diagnostics.
- Non-loopback endpoints require HTTPS.
- See [Nodecode Zero Data Retention](https://nodecode.ai/zero-data-retention) for API privacy guarantees.

## Development and Testing

```bash
composer install
composer validate --strict
vendor/bin/phpunit
```

## License

MIT License. Copyright (c) 2026 Foresight Labs.
