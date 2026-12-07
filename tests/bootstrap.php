<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (!defined('YII_ENV')) {
    define('YII_ENV', 'test');
}
if (!defined('YII_DEBUG')) {
    define('YII_DEBUG', true);
}
if (!class_exists('Yii', false)) {
    require_once dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
}
if (!class_exists('Craft', false)) {
    require_once dirname(__DIR__) . '/vendor/craftcms/cms/src/Craft.php';
}
