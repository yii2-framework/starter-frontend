<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\console\Application as ConsoleApplication;
use yii\di\Container;
use yii\jquery\widgets\ActiveFormClientScript;
use yii\web\Application as WebApplication;
use yii\widgets\ActiveForm as CoreActiveForm;
use yii2\extensions\bootstrap6\ActiveForm;
use yii2\extensions\bootstrap6\asset\{BootstrapAsset, BootstrapPluginAsset};
use yii2\framework\starter\frontend\bootstrap\Bootstrap;

use function str_replace;
use function sys_get_temp_dir;

/**
 * Unit tests for {@see Bootstrap} wiring Bootstrap 6 into an application without a configuration line.
 */
#[CoversClass(Bootstrap::class)]
final class BootstrapTest extends TestCase
{
    public function testAliasTheConfigurationRemovesIsSetToTheNodeModulesDirectory(): void
    {
        $app = $this->webApplication(['aliases' => ['@npm' => null]]);

        self::assertFalse(
            Yii::getAlias('@npm', false),
            "The alias must be unset before 'bootstrap()' runs.",
        );

        (new Bootstrap())->bootstrap($app);

        self::assertSame(
            self::path($app->getBasePath() . '/node_modules'),
            self::npmAlias(),
            "The alias must point to 'node_modules' in the base path.",
        );
    }

    public function testConsoleApplicationGetsTheAliasAndTheClientScriptsButNoAssetManager(): void
    {
        $app = new ConsoleApplication(['id' => 'console', 'basePath' => sys_get_temp_dir()]);

        (new Bootstrap())->bootstrap($app);

        self::assertSame(
            [
                self::path($app->getBasePath() . '/node_modules'),
                true,
                false,
                Bootstrap::PARAMS,
            ],
            [
                self::npmAlias(),
                Yii::$container->has(ActiveForm::class),
                $app->has('assetManager', true),
                $app->params,
            ],
            'A console application should get the alias and the definitions, and no asset manager.',
        );
    }

    public function testSettingsTheApplicationAlreadyConfiguresAreKept(): void
    {
        $app = $this->webApplication(
            [
                'params' => ['app.brand' => 'Acme', 'adminEmail' => 'admin@example.com'],
                'aliases' => ['@npm' => '/custom/node_modules'],
                'components' => [
                    'assetManager' => [
                        'bundles' => [
                            BootstrapAsset::class => ['minified' => false],
                            BootstrapPluginAsset::class => false,
                        ],
                    ],
                ],
                'container' => ['definitions' => [ActiveForm::class => ['options' => ['class' => 'mine']]]],
            ],
        );

        (new Bootstrap())->bootstrap($app);

        self::assertSame(
            [
                [...Bootstrap::PARAMS, 'app.brand' => 'Acme', 'adminEmail' => 'admin@example.com'],
                '/custom/node_modules',
                ['options' => ['class' => 'mine'], 'class' => ActiveForm::class],
                [BootstrapAsset::class => ['minified' => false], BootstrapPluginAsset::class => false],
            ],
            [
                $app->params,
                self::npmAlias(),
                Yii::$container->getDefinitions()[ActiveForm::class] ?? null,
                $app->getAssetManager()->bundles,
            ],
            'The parameters, the alias, the form definition and the bundles of the application should stay as they are.',
        );
    }

    public function testWebApplicationGetsTheAliasTheClientScriptsAndTheMinifiedBundles(): void
    {
        $app = $this->webApplication();

        (new Bootstrap())->bootstrap($app);

        $definitions = Yii::$container->getDefinitions();

        self::assertSame(
            [
                self::path($app->getBasePath() . '/node_modules'),
                ['clientScript' => ['class' => ActiveFormClientScript::class], 'class' => ActiveForm::class],
                ['clientScript' => ['class' => ActiveFormClientScript::class], 'class' => CoreActiveForm::class],
                [BootstrapAsset::class => ['minified' => true], BootstrapPluginAsset::class => ['minified' => true]],
            ],
            [
                self::npmAlias(),
                $definitions[ActiveForm::class] ?? null,
                $definitions[CoreActiveForm::class] ?? null,
                $app->getAssetManager()->bundles,
            ],
            'The alias, both form definitions and the two minified bundles should be registered.',
        );
    }

    public function testWebApplicationThatTurnsBundlesOffIsLeftAlone(): void
    {
        $app = $this->webApplication(['components' => ['assetManager' => ['bundles' => false]]]);

        (new Bootstrap())->bootstrap($app);

        self::assertFalse(
            $app->getAssetManager()->bundles,
            "An application that sets 'bundles' to 'false' should keep it.",
        );
    }

    protected function tearDown(): void
    {
        Yii::$container = new Container();

        Yii::setAlias('@npm', null);

        parent::tearDown();
    }

    /**
     * Returns the `@npm` alias with forward slashes.
     */
    private static function npmAlias(): string
    {
        return self::path(Yii::getAlias('@npm'));
    }

    /**
     * Returns a path with forward slashes, so an expectation holds on Windows too: there the base path of the
     * application is resolved to its long name with backslashes.
     */
    private static function path(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    /**
     * Returns a web application with the given configuration on top of the minimum one.
     *
     * @param array<string, mixed> $config Configuration that extends or replaces the minimum one.
     */
    private function webApplication(array $config = []): WebApplication
    {
        $components = $config['components'] ?? [];

        unset($config['components']);

        return new WebApplication(
            [
                'id' => 'web',
                'basePath' => sys_get_temp_dir(),
                'components' => [
                    'assetManager' => ['basePath' => sys_get_temp_dir(), 'baseUrl' => '/assets'],
                    'request' => ['cookieValidationKey' => 'test', 'scriptFile' => __FILE__, 'scriptUrl' => '/'],
                    ...(is_array($components) ? $components : []),
                ],
                ...$config,
            ],
        );
    }
}
