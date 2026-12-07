<?php

declare(strict_types=1);

namespace nodecode\craft;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\console\Application as ConsoleApplication;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Utilities;
use craft\web\twig\variables\CraftVariable;
use nodecode\craft\models\Settings;
use nodecode\craft\services\ClientService;
use nodecode\craft\utilities\NodecodeUtility;
use nodecode\craft\variables\NodecodeVariable;
use yii\base\Event;

/**
 * Nodecode AI plugin for Craft CMS 5.
 *
 * @method static Plugin|null getInstance()
 * @method Settings getSettings()
 * @property-read ClientService $client
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = true;

    public static function config(): array
    {
        return [
            'components' => [
                'client' => ClientService::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        if (Craft::$app instanceof ConsoleApplication) {
            $this->controllerNamespace = 'nodecode\\craft\\console\\controllers';
        }

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('nodecode', NodecodeVariable::class);
            }
        );

        Event::on(
            Utilities::class,
            Utilities::EVENT_REGISTER_UTILITIES,
            static function (RegisterComponentTypesEvent $event): void {
                $event->types[] = NodecodeUtility::class;
            }
        );
    }

    public function getClient(): ClientService
    {
        /** @var ClientService $client */
        $client = $this->get('client');

        return $client;
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('nodecode/_settings', [
            'plugin' => $this,
            'settings' => $this->getSettings(),
        ]);
    }
}
