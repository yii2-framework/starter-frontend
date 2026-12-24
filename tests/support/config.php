<?php

declare(strict_types=1);

/**
 * Web application for the PHPUnit suite: the classes, parameters and mail layouts of `yii2-framework/starter` in
 * `vendor/`, without a layer and without accounts. {@see WebTestCase::config()} merges the configuration file of a
 * layer into it.
 *
 * The runtime directory and the SQLite database live under the directory
 * {@see WebTestCase::runtimePath()} returns; the cookie validation key is fixed, CSRF
 * is not checked and the response is kept in memory. The bundles that need npm packages are switched off, because this
 * repository installs none.
 */

use app\assets\FontAsset;
use app\usecases\shared\identity\GuestIdentity;
use app\usecases\shared\view\{PhpViewRenderer, ViewRendererInterface};
use yii\caching\ArrayCache;
use yii\db\Connection;
use yii\mail\MailerInterface;
use yii\symfonymailer\{Mailer, Message};
use yii\web\{JqueryAsset, JsonParser};
use yii2\extensions\bootstrap6\asset\{BootstrapAsset, BootstrapPluginAsset};
use yii2\framework\starter\frontend\tests\support\{TestResponse, WebTestCase};

$root = dirname(__DIR__, 2);

$starter = "{$root}/vendor/yii2-framework/starter";

/** @var array<string, mixed> $params */
$params = require "{$starter}/config/params.php";

return [
    'id' => 'layer-tests',
    'runtimePath' => WebTestCase::runtimePath(),
    // the base path is the layer, so `@vendor`, where Yii reads `yiisoft/extensions.php`, has to be named.
    'vendorPath' => "{$root}/vendor",
    'actionNamespace' => 'app\\usecases',
    'aliases' => [
        // the home page shows an excerpt of `config/web.php`, a file of the project that this repository does not have.
        '@app/config' => __DIR__ . '/app-config',
    ],
    'defaultRoute' => 'site/home',
    'params' => $params,
    'viewPath' => '@app/resources/views',
    'components' => [
        'assetManager' => [
            'basePath' => '@runtime/assets',
            'baseUrl' => '/assets',
            'bundles' => [
                BootstrapAsset::class => false,
                BootstrapPluginAsset::class => false,
                FontAsset::class => false,
                JqueryAsset::class => false,
            ],
        ],
        'cache' => [
            'class' => ArrayCache::class,
        ],
        'db' => [
            'class' => Connection::class,
            'dsn' => 'sqlite:@runtime/db.sqlite',
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
            // keep the output buffers that PHPUnit opened, and return instead of calling `exit()`.
            'discardExistingOutput' => false,
            'silentExitOnException' => true,
        ],
        'mailer' => MailerInterface::class,
        'request' => [
            'cookieValidationKey' => 'test-cookie-validation-key',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => JsonParser::class,
            ],
        ],
        'response' => [
            'class' => TestResponse::class,
        ],
        'session' => [
            'savePath' => '@runtime/sessions',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
        ],
        'user' => [
            'identityClass' => GuestIdentity::class,
            'loginUrl' => null,
        ],
    ],
    'container' => [
        'definitions' => [
            ViewRendererInterface::class => PhpViewRenderer::class,
        ],
        'singletons' => [
            MailerInterface::class => [
                'class' => Mailer::class,
                'messageClass' => Message::class,
                'useFileTransport' => true,
                'viewPath' => "{$starter}/resources/mail",
            ],
        ],
    ],
];
