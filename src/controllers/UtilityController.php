<?php

declare(strict_types=1);

namespace nodecode\craft\controllers;

use Craft;
use craft\web\Controller;
use nodecode\craft\Plugin;
use yii\web\Response;

/**
 * Admin-only Control Panel controller for Nodecode AI connection checks.
 */
class UtilityController extends Controller
{
    public function actionTestConnection(): Response
    {
        $this->requireAdmin();
        $this->requirePostRequest();

        $result = Plugin::getInstance()->getClient()->testConnection();

        if ($this->request->getAcceptsJson()) {
            return $this->asJson($result);
        }

        if ($result['ok']) {
            $models = $result['models'] !== [] ? implode(', ', $result['models']) : 'none listed';
            Craft::$app->getSession()->setNotice(
                "Connected to {$result['baseUrl']} ({$result['modelCount']} models: {$models})."
            );
        } else {
            Craft::$app->getSession()->setError(
                'Nodecode connection failed: ' . ($result['error'] ?? 'Unknown error')
            );
        }

        return $this->redirect('utilities/nodecode-ai');
    }
}
