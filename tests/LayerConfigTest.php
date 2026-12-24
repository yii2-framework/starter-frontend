<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\usecases\shared\view\ViewRendererInterface;
use Closure;
use PHPForge\Debug\Capture\CapturePolicy;
use PHPForge\Inertia\Debug\{InertiaCollector, InertiaPanel};
use PHPForge\Vite\Debug\{ViteCollector, VitePanel};
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Yii;
use yii\debug\Module as DebugModule;
use yii\di\Container;
use yii\helpers\{ArrayHelper, FileHelper};
use yii2\framework\starter\frontend\inertia\Bootstrap;
use yii2\framework\starter\frontend\tests\Provider\{InertiaLayerProvider, LayerConfigProvider};

use function array_keys;
use function copy;
use function dirname;
use function file_put_contents;
use function getenv;
use function is_string;

/**
 * Tests for `config/extensions/frontend.php`, the configuration file of each layer, alone and merged by the
 * `config/web.php` that `yii2-framework/starter` scaffolds.
 *
 * {@see InertiaLayerProvider} and {@see LayerConfigProvider} for test case data providers.
 */
final class LayerConfigTest extends TestCase
{
    #[DataProviderExternal(InertiaLayerProvider::class, 'names')]
    public function testDebuggerOptionsMergeWithTheFilesThatDeclareTheDebugger(string $layer): void
    {
        // the files load in name order: `debug.php`, `frontend.php` and the one of a runtime layer.
        $config = ArrayHelper::merge(
            ['modules' => ['debug' => ['class' => DebugModule::class]]],
            self::file($layer),
            ['modules' => ['debug' => ['allowedIPs' => ['127.0.0.1']]]],
        );

        $debug = (array) ArrayHelper::getValue($config, 'modules.debug');
        $collectors = (array) ($debug['collectors'] ?? []);

        self::assertSame(
            [
                ['class', 'collectors', 'dispatchers', 'panels', 'allowedIPs'],
                ['inertia', 'vite'],
                ViteCollector::class,
                ['inertia' => 'inertia', 'vite' => 'vite'],
                ['inertia' => InertiaPanel::class, 'vite' => VitePanel::class],
            ],
            [
                array_keys($debug),
                array_keys($collectors),
                $collectors['vite'] ?? null,
                $debug['dispatchers'] ?? null,
                $debug['panels'] ?? null,
            ],
            'Only collectors, dispatchers and panels should be added to the debugger.',
        );

        $collector = $collectors['inertia'] ?? null;

        self::assertInstanceOf(
            InertiaCollector::class,
            $collector instanceof Closure ? $collector(new CapturePolicy()) : null,
            'The closure must build the Inertia collector.',
        );
    }

    #[DataProviderExternal(InertiaLayerProvider::class, 'entrypoints')]
    public function testGlueClassIsBuiltWithTheEntryPointOfTheLayer(string $layer, string $entrypoint): void
    {
        /** @var array{class: class-string<Bootstrap>} $definition */
        $definition = ArrayHelper::getValue(self::file($layer), 'bootstrap.0');

        self::assertSame(
            $entrypoint,
            (new ReflectionProperty(Bootstrap::class, 'entrypoint'))->getValue(Yii::createObject($definition)),
            'The container must build the glue class with the entry point.',
        );
    }

    /**
     * @param array<array-key, mixed>|string $glue
     */
    #[DataProviderExternal(LayerConfigProvider::class, 'layers')]
    public function testStarterWebConfigurationMergesTheFileOfTheLayer(
        string $layer,
        array|string $glue,
        string $renderer,
    ): void {
        $web = require $this->projectConfig($layer) . '/web.php';

        self::assertIsArray(
            $web,
            'Configuration must be an array.',
        );
        self::assertSame(
            [
                ['log', $glue],
                $renderer,
                [],
            ],
            [
                $web['bootstrap'] ?? null,
                ArrayHelper::getValue($web, ['container', 'definitions', ViewRendererInterface::class]),
                $web['modules'] ?? null,
            ],
            "The glue class should follow 'log', the renderer be bound and the debugger dropped outside 'dev'.",
        );
    }

    protected function tearDown(): void
    {
        Yii::$container = new Container();

        parent::tearDown();
    }

    /**
     * Returns what the configuration file of a layer returns.
     *
     * @return array<string, mixed>
     */
    private static function file(string $layer): array
    {
        /** @var array<string, mixed> */
        return require dirname(__DIR__) . "/layers/{$layer}/config/extensions/frontend.php";
    }

    /**
     * Returns the `config` directory of a project built from the starter with the layer applied: the `web.php` and
     * `db.php` of the starter in `vendor/`, a `params.php` with a cookie validation key, and the file of the layer.
     *
     * Infection runs several test processes at once and gives each one a `TEST_TOKEN`, which keeps their directories
     * apart.
     */
    private function projectConfig(string $layer): string
    {
        $root = dirname(__DIR__);
        $token = getenv('TEST_TOKEN');
        $config = "{$root}/runtime/config-{$layer}" . (is_string($token) && $token !== '' ? "-{$token}" : '') . '/config';
        $starter = "{$root}/vendor/yii2-framework/starter/config";

        FileHelper::removeDirectory(dirname($config));
        FileHelper::createDirectory("{$config}/extensions");

        $copies = [
            "{$starter}/web.php" => "{$config}/web.php",
            "{$starter}/db.php" => "{$config}/db.php",
            "{$root}/layers/{$layer}/config/extensions/frontend.php" => "{$config}/extensions/frontend.php",
        ];

        foreach ($copies as $source => $destination) {
            if (!copy($source, $destination)) {
                throw new RuntimeException(
                    "Unable to copy '{$source}'.",
                );
            }
        }

        if (file_put_contents("{$config}/params.php", "<?php\n\nreturn ['cookieValidationKey' => 'test'];\n") === false) {
            throw new RuntimeException(
                'Unable to write params.php.',
            );
        }

        return $config;
    }
}
