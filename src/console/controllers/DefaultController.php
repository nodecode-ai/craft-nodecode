<?php

declare(strict_types=1);

namespace nodecode\craft\console\controllers;

use craft\console\Controller;
use nodecode\craft\exceptions\NodecodeException;
use nodecode\craft\Plugin;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Craft CLI commands for Nodecode Cyber v1 and Decide v1.
 */
class DefaultController extends Controller
{
    public $defaultAction = 'check';

    public ?string $model = null;
    public ?string $system = null;

    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if (in_array($actionID, ['chat', 'decide'], true)) {
            $options[] = 'model';
            $options[] = 'system';
        }
        return $options;
    }

    /**
     * Check connectivity and configuration against the configured Nodecode API endpoint.
     */
    public function actionCheck(): int
    {
        $result = Plugin::getInstance()->getClient()->testConnection();
        if (!$result['ok']) {
            $this->stderr("Connection failed: {$result['error']}
", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $authLabel = $result['configured'] ? 'configured' : 'missing (set NODECODE_API_KEY)';
        $this->stdout("Connected to {$result['baseUrl']} ({$result['modelCount']} models, API key: {$authLabel})
", Console::FG_GREEN);
        foreach ($result['models'] as $id) {
            $this->stdout("  - {$id}
");
        }

        return ExitCode::OK;
    }

    /**
     * Print available Nodecode model IDs.
     */
    public function actionModels(): int
    {
        try {
            $models = Plugin::getInstance()->getClient()->models();
            foreach ($models as $m) {
                $id = is_string($m['id'] ?? null) ? $m['id'] : '';
                $name = is_string($m['name'] ?? null) ? $m['name'] : '';
                $this->stdout($name !== '' ? "{$id} - {$name}
" : "{$id}
");
            }
            return ExitCode::OK;
        } catch (NodecodeException $e) {
            $this->stderr($e->getMessage() . "
", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Run a single-turn chat completion via Cyber v1 (or --model).
     */
    public function actionChat(string $prompt): int
    {
        try {
            $opts = [];
            if ($this->model !== null && $this->model !== '') {
                $opts['model'] = $this->model;
            }
            $response = Plugin::getInstance()->getClient()->complete($prompt, $this->system, $opts);
            $this->stdout($response->content . "
");
            return ExitCode::OK;
        } catch (NodecodeException $e) {
            $this->stderr($e->getMessage() . "
", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * Run a classification decision via Decide v1.
     */
    public function actionDecide(string $prompt): int
    {
        try {
            $opts = [];
            if ($this->model !== null && $this->model !== '') {
                $opts['model'] = $this->model;
            }
            $response = Plugin::getInstance()->getClient()->decide($prompt, [], $opts);
            $this->stdout($response->content . "
");
            return ExitCode::OK;
        } catch (NodecodeException $e) {
            $this->stderr($e->getMessage() . "
", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }
}
