<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\migrations\M260330000000CreateUserTable;
use app\usecases\shared\user\User;
use app\usecases\shared\view\{AccountRoutes, Navigation};
use Closure;
use PHPForge\Vite\Configuration\{DevelopmentConfiguration, ProductionConfiguration};
use PHPForge\Vite\Vite;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Yii;
use yii\base\InvalidConfigException;
use yii\console\Application as ConsoleApplication;
use yii\db\Connection;
use yii\debug\Module as DebugModule;
use yii\di\Container;
use yii\helpers\FileHelper;
use yii\inertia\Manager;
use yii\web\Application as WebApplication;
use yii2\framework\starter\frontend\inertia\{Bootstrap, ReactRefreshPreambleProvider};
use yii2\framework\starter\frontend\tests\support\NamelessIdentity;

use function array_keys;
use function array_map;
use function basename;
use function chdir;
use function dirname;
use function file_put_contents;
use function getcwd;
use function getenv;
use function hash;
use function is_array;
use function is_string;
use function realpath;
use function sort;
use function str_replace;
use function unlink;

/**
 * Unit tests for {@see Bootstrap} wiring Inertia.js and Vite into a web application without a configuration line.
 */
#[CoversClass(Bootstrap::class)]
final class InertiaBootstrapTest extends TestCase
{
    private const string MANIFEST = <<<JSON
    {
        "resources/js/app.jsx": {
            "file": "assets/app.js",
            "src": "resources/js/app.jsx",
            "isEntry": true
        }
    }
    JSON;
    private string $cwd = '';

    /**
     * @var array<mixed>
     */
    private array $server = [];
    private string $webroot = '';

    public function testAccountRoutesFollowTheContainer(): void
    {
        $app = $this->bootstrapped();

        Yii::$container->set(AccountRoutes::class, ['login' => '/account/login', 'logout' => '/account/logout']);

        self::assertSame(
            [
                'index' => '/user/index',
                'login' => '/account/login',
                'logout' => '/account/logout',
                'signup' => '/user/signup',
            ],
            self::resolve($this->sharedProps($app), 'accountRoutes'),
            'The routes a layer declares should replace the ones of the starter.',
        );
    }

    public function testBlankHotFileKeepsTheBuild(): void
    {
        $this->write('hot', " \n");

        self::assertInstanceOf(
            ProductionConfiguration::class,
            $this->viteConfiguration($this->bootstrapped()),
            'A blank hot file must not select the development server.',
        );
    }

    public function testComponentsTheApplicationConfiguresAreKept(): void
    {
        $app = $this->webApplication(
            [
                'inertia' => ['class' => Manager::class, 'rootView' => '@app/views/inertia.php'],
                'vite' => ['class' => Vite::class, '__construct()' => ['configuration' => 'mine']],
            ],
        );

        (new Bootstrap('resources/js/app.jsx'))->bootstrap($app);

        self::assertSame(
            [
                ['class' => Manager::class, 'rootView' => '@app/views/inertia.php'],
                ['class' => Vite::class, '__construct()' => ['configuration' => 'mine']],
            ],
            [$app->getComponents()['inertia'] ?? null, $app->getComponents()['vite'] ?? null],
            'Both definitions of the application should stay as they are.',
        );
    }

    public function testConsoleApplicationGetsNothing(): void
    {
        $app = new ConsoleApplication(['id' => 'console', 'basePath' => $this->webroot]);

        (new Bootstrap('resources/js/app.jsx'))->bootstrap($app);

        self::assertSame(
            [false, false, false],
            [$app->has('inertia'), $app->has('vite'), Yii::getAlias('@inertia', false)],
            'A console application must get no component and no alias.',
        );
    }

    public function testHotFileSelectsTheDevelopmentServerWithTheInlineModules(): void
    {
        $this->write('hot', "http://localhost:5174\n");

        $configuration = $this->viteConfiguration(
            $this->bootstrapped(new Bootstrap('resources/js/app.jsx', [ReactRefreshPreambleProvider::class])),
        );

        self::assertInstanceOf(
            DevelopmentConfiguration::class,
            $configuration,
            'The hot file must select the development server.',
        );
        self::assertSame(
            ['http://localhost:5174', [ReactRefreshPreambleProvider::class]],
            [
                $configuration->devServerUrl,
                array_map(static fn(object $provider): string => $provider::class, $configuration->inlineModuleProviders),
            ],
            'The address of the hot file and the inline module providers should be used.',
        );
    }

    public function testRelativeWebRootIsResolvedToAnAbsolutePath(): void
    {
        // a worker started as `php public/index.php` from the project root has a relative entry script.
        chdir(dirname($this->webroot));

        $app = $this->webApplication(scriptFile: basename($this->webroot) . '/index.php');

        (new Bootstrap('resources/js/app.jsx'))->bootstrap($app);

        $configuration = $this->viteConfiguration($app);

        self::assertSame(
            realpath($this->webroot) . '/build/.vite/manifest.json',
            $configuration instanceof ProductionConfiguration ? $configuration->manifestPath : null,
            'The manifest path must be absolute.',
        );
    }

    public function testSharedPropsOfAGuest(): void
    {
        $app = $this->bootstrapped();

        $props = $this->sharedProps($app);

        self::assertSame(
            [
                ['accountRoutes', 'appName', 'auth', 'canAccessDebug', 'csrfToken', 'navigation'],
                [
                    'index' => '/user/index',
                    'login' => '/user/login',
                    'logout' => '/user/logout',
                    'signup' => '/user/signup',
                ],
                'Lab',
                ['isGuest' => true, 'user' => null],
                false,
                $app->getRequest()->getCsrfToken(),
                Navigation::items($app->getUser()),
            ],
            [
                self::sortedKeys($props),
                self::resolve($props, 'accountRoutes'),
                self::resolve($props, 'appName'),
                self::resolve($props, 'auth'),
                self::resolve($props, 'canAccessDebug'),
                self::resolve($props, 'csrfToken'),
                self::resolve($props, 'navigation'),
            ],
            'A guest should get the account routes, the application name, no user, no debugger, the token and the guest entries.',
        );
    }

    public function testSharedPropsOfAnIdentityThatCannotExportItsFields(): void
    {
        $app = $this->bootstrapped();

        $app->getUser()->setIdentity(new NamelessIdentity(7));

        self::assertSame(
            ['isGuest' => false, 'user' => ['id' => 7]],
            self::resolve($this->sharedProps($app), 'auth'),
            'Only the ID of the identity should be exposed.',
        );
    }

    public function testSharedPropsOfASignedInUserExposeOnlyTheIdentityFields(): void
    {
        $app = $this->bootstrapped();

        // the record reads its attributes from the table, which the migration of the starter creates.
        (new M260330000000CreateUserTable(['compact' => true, 'db' => $app->getDb()]))->up();

        $user = new User();

        $user->id = 3;
        $user->username = 'tester';
        $user->email = 'tester@example.com';
        $user->password_hash = 'secret-hash';
        $user->auth_key = 'secret-key';

        $app->getUser()->setIdentity($user);

        self::assertSame(
            ['isGuest' => false, 'user' => ['id' => 3, 'username' => 'tester', 'email' => 'tester@example.com']],
            self::resolve($this->sharedProps($app), 'auth'),
            'Only the identity fields should be exposed.',
        );
    }

    public function testTheDebuggerIsOfferedOnlyToAnAllowedAddress(): void
    {
        $allowed = $this->bootstrapped(modules: ['debug' => ['class' => DebugModule::class, 'allowedIPs' => ['10.0.0.*']]]);
        $refused = $this->bootstrapped(modules: ['debug' => ['class' => DebugModule::class, 'allowedIPs' => ['10.0.1.1']]]);

        self::assertSame(
            [true, false],
            [self::resolve($this->sharedProps($allowed), 'canAccessDebug'), self::resolve($this->sharedProps($refused), 'canAccessDebug')],
            'Only an address the debugger allows should be offered the debugger.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenTheWebRootDoesNotExist(): void
    {
        $app = $this->webApplication(scriptFile: "{$this->webroot}/missing/index.php");

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage("The web root '{$this->webroot}/missing' does not exist.");

        (new Bootstrap('resources/js/app.jsx'))->bootstrap($app);
    }

    public function testVersionFollowsTheBuildAndTheDevelopmentServerWithinOneProcess(): void
    {
        $manager = $this->manager($this->bootstrapped());

        $versions = [$manager->getVersion()];

        $this->write('build/.vite/manifest.json', self::MANIFEST);

        $versions[] = $manager->getVersion();

        $this->write('build/.vite/manifest.json', self::MANIFEST . "\n");

        $versions[] = $manager->getVersion();

        $this->write('hot', "http://localhost:5173\n");

        $versions[] = $manager->getVersion();

        unlink("{$this->webroot}/hot");

        $versions[] = $manager->getVersion();

        self::assertSame(
            [
                '',
                hash('xxh128', self::MANIFEST),
                hash('xxh128', self::MANIFEST . "\n"),
                hash('xxh128', 'dev:http://localhost:5173'),
                hash('xxh128', self::MANIFEST . "\n"),
            ],
            $versions,
            'The version should follow every change of the build and of the hot file.',
        );
    }

    public function testWebApplicationGetsTheInertiaManagerAndTheViteComponent(): void
    {
        $app = $this->bootstrapped();

        $manager = $this->manager($app);
        $configuration = $this->viteConfiguration($app);

        $definition = $app->getComponents()['vite'] ?? null;

        self::assertInstanceOf(
            ProductionConfiguration::class,
            $configuration,
            'Without the hot file the build manifest must be used.',
        );
        self::assertSame(
            [
                Bootstrap::ROOT_VIEW,
                // the glue resolves the web root, so on Windows the path has its separators.
                realpath($this->webroot) . '/build/.vite/manifest.json',
                '/base/build',
                ['resources/js/app.jsx'],
                Vite::class,
                str_replace('\\', '/', dirname(__DIR__)) . '/vendor/yii2-extensions/inertia/src',
            ],
            [
                $manager->rootView,
                $configuration->manifestPath,
                $configuration->assetBaseUrl,
                is_array($definition) && is_array($definition['__construct()'] ?? null)
                    ? $definition['__construct()']['entrypoints'] ?? null
                    : null,
                is_array($definition) ? $definition['class'] ?? null : null,
                str_replace('\\', '/', Yii::getAlias('@inertia')),
            ],
            'The root view, the manifest, the asset URL, the entry point and the alias should be set.',
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = $_SERVER;
        $this->cwd = (string) getcwd();

        $token = getenv('TEST_TOKEN');

        $this->webroot = dirname(__DIR__) . '/runtime/inertia-bootstrap'
            . (is_string($token) && $token !== '' ? "-{$token}" : '');

        FileHelper::removeDirectory($this->webroot);
        FileHelper::createDirectory("{$this->webroot}/build/.vite");
    }

    protected function tearDown(): void
    {
        Yii::$container = new Container();

        Yii::setAlias('@inertia', null);

        FileHelper::removeDirectory($this->webroot);

        $_SERVER = $this->server;

        chdir($this->cwd);

        parent::tearDown();
    }

    /**
     * Returns a web application bootstrapped by {@see Bootstrap}, by default for the React entry point.
     *
     * @param array<string, mixed> $modules Modules of the application.
     */
    private function bootstrapped(Bootstrap|null $bootstrap = null, array $modules = []): WebApplication
    {
        $app = $this->webApplication(modules: $modules);

        ($bootstrap ?? new Bootstrap('resources/js/app.jsx'))->bootstrap($app);

        return $app;
    }

    private function manager(WebApplication $app): Manager
    {
        $manager = $app->get('inertia');

        if (!$manager instanceof Manager) {
            throw new RuntimeException(
                "The 'inertia' component is not a manager.",
            );
        }

        return $manager;
    }

    /**
     * Returns the value a shared prop resolves to.
     *
     * @param array<string, Closure(): mixed> $props Shared props of the manager.
     */
    private static function resolve(array $props, string $name): mixed
    {
        $prop = $props[$name] ?? throw new RuntimeException(
            "The shared prop '{$name}' is not registered.",
        );

        return $prop();
    }

    /**
     * Returns the shared props the manager of an application resolves.
     *
     * @return array<string, Closure(): mixed>
     */
    private function sharedProps(WebApplication $app): array
    {
        /** @var array<string, Closure(): mixed> */
        return $this->manager($app)->shared;
    }

    /**
     * Returns the keys of an array in ascending order.
     *
     * @param array<string, mixed> $values
     *
     * @return list<string>
     */
    private static function sortedKeys(array $values): array
    {
        $keys = array_keys($values);

        sort($keys);

        return $keys;
    }

    private function viteConfiguration(WebApplication $app): DevelopmentConfiguration|ProductionConfiguration
    {
        $definition = $app->getComponents()['vite'] ?? null;
        $configuration = is_array($definition) && is_array($definition['__construct()'] ?? null)
            ? $definition['__construct()']['configuration'] ?? null
            : null;

        if (
            !$configuration instanceof DevelopmentConfiguration
            && !$configuration instanceof ProductionConfiguration
        ) {
            throw new RuntimeException(
                "The 'vite' component has no configuration.",
            );
        }

        return $configuration;
    }

    /**
     * Returns a web application whose web root is the directory of this test, served under `/base`.
     *
     * @param array<string, mixed> $components Components that extend or replace the minimum ones.
     * @param array<string, mixed> $modules Modules of the application.
     * @param string|null $scriptFile Entry script, or `null` for `index.php` in the web root of the test.
     */
    private function webApplication(
        array $components = [],
        array $modules = [],
        string|null $scriptFile = null,
    ): WebApplication {
        $_SERVER['REMOTE_ADDR'] = '10.0.0.5';

        return new WebApplication(
            [
                'id' => 'web',
                'name' => 'Lab',
                'basePath' => $this->webroot,
                'components' => [
                    'request' => [
                        'cookieValidationKey' => 'test',
                        'scriptFile' => $scriptFile ?? "{$this->webroot}/index.php",
                        'scriptUrl' => '/base/index.php',
                    ],
                    'db' => ['class' => Connection::class, 'dsn' => 'sqlite::memory:'],
                    'user' => ['identityClass' => User::class, 'enableSession' => false],
                    ...$components,
                ],
                'modules' => $modules,
            ],
        );
    }

    private function write(string $file, string $content): void
    {
        if (file_put_contents("{$this->webroot}/{$file}", $content) === false) {
            throw new RuntimeException(
                "Unable to write '{$file}'.",
            );
        }
    }
}
