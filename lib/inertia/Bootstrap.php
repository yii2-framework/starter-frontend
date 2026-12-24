<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\inertia;

use app\usecases\shared\view\Navigation;
use PHPForge\Vite\Configuration\{DevelopmentConfiguration, ProductionConfiguration};
use PHPForge\Vite\Development\InlineModuleProviderInterface;
use PHPForge\Vite\Vite;
use Yii;
use yii\base\{Arrayable, BootstrapInterface, InvalidConfigException};
use yii\debug\{IpAllowlist, Module as DebugModule};
use yii\inertia\{Bootstrap as InertiaBootstrap, Manager};
use yii\web\{Application, IdentityInterface};

use function array_map;
use function file_get_contents;
use function hash;
use function is_array;
use function realpath;
use function trim;

/**
 * Wires Inertia.js and Vite into an application built from `yii2-framework/starter`, so the project needs no line for
 * them in `config/web.php`.
 *
 * The `inertia-react` and `inertia-vue` layers register this class in `config/extensions/frontend.php`, whose
 * `bootstrap` list the `config/web.php` of the starter appends to its own, so Yii runs it on every web request, also in
 * a worker that serves many requests in one process. It registers:
 *
 * - the `inertia` component ({@see Manager}) with the root view of the layer, the shared props the clients read and an
 *   asset version that changes with every build and when the Vite development server starts or stops;
 * - the response handling of `yii2-extensions/inertia` ({@see InertiaBootstrap});
 * - the `vite` component ({@see Vite}), which loads the client from the Vite development server while `npm run dev`
 *   runs, and from the build manifest otherwise.
 *
 * A component the application already configures is left as it is. A console application gets nothing.
 */
final readonly class Bootstrap implements BootstrapInterface
{
    /**
     * File under the web root that `npm run dev` writes with the address of the Vite development server and removes
     * when it stops.
     */
    public const string HOT_FILE = 'hot';
    /**
     * Properties of the signed-in identity the clients receive in the `auth.user` shared prop, when the identity can
     * export them; never the whole record, which holds the password hash and the tokens.
     */
    public const array IDENTITY_FIELDS = ['id', 'username', 'email'];
    /**
     * Build manifest that `npm run build` writes, relative to the web root.
     */
    public const string MANIFEST_FILE = 'build/.vite/manifest.json';
    /**
     * Root view the `inertia` component renders for a full page visit.
     */
    public const string ROOT_VIEW = '@app/resources/views/app.php';

    /**
     * @param string $entrypoint Client entry point that Vite builds, relative to the project root, for example
     * `resources/js/app.jsx`.
     * @param list<class-string<InlineModuleProviderInterface>> $inlineModuleProviders Classes of the inline modules
     * the page loads before the client while the development server runs, for example the React Refresh preamble.
     */
    public function __construct(
        private string $entrypoint,
        private array $inlineModuleProviders = [],
    ) {}

    /**
     * Registers the `inertia` and `vite` components and the response handling of `yii2-extensions/inertia` in a web
     * application.
     *
     * @param \yii\base\Application $app Application being bootstrapped.
     *
     * @throws InvalidConfigException if the web root, `@webroot`, does not exist.
     */
    public function bootstrap($app): void
    {
        if (!$app instanceof Application) {
            return;
        }

        $webroot = self::webroot();

        if (!$app->has('inertia')) {
            $app->set(
                'inertia',
                [
                    'class' => Manager::class,
                    'rootView' => self::ROOT_VIEW,
                    'shared' => self::sharedProps($app),
                    'version' => static fn(): string => self::version($webroot),
                ],
            );
        }

        // sets the `@inertia` alias and, for an Inertia request, the handler that turns redirects into protocol answers.
        (new InertiaBootstrap())->bootstrap($app);

        if (!$app->has('vite')) {
            $app->set(
                'vite',
                [
                    'class' => Vite::class,
                    // a definition, not an instance: the debugger hands its collector to the constructor.
                    '__construct()' => [
                        'configuration' => $this->configuration($webroot, Yii::getAlias('@web')),
                        'entrypoints' => [$this->entrypoint],
                    ],
                ],
            );
        }
    }

    /**
     * Returns whether the debugger of the application accepts the address of the current request.
     *
     * Checks the `allowedIPs` and `allowedHosts` of the `debug` module; a `checkAccessCallback` is not evaluated.
     *
     * @return bool `false` also when the application declares no debugger, or only options for one.
     */
    private static function canAccessDebug(Application $app): bool
    {
        $definition = $app->getModules()['debug'] ?? null;

        // layers set options for a debugger that another file declares; without a class the module cannot load.
        if (is_array($definition) && !isset($definition['class']) && !isset($definition['__class'])) {
            return false;
        }

        $module = $app->getModule('debug');

        if (!$module instanceof DebugModule) {
            return false;
        }

        return (new IpAllowlist($module->allowedIPs, $module->allowedHosts))->matches(
            $app->getRequest()->getUserIP() ?? '',
        );
    }

    /**
     * Returns the Vite configuration of the current request: the development server while its address is in
     * {@see HOT_FILE}, the build manifest otherwise.
     *
     * @param string $webroot Web root of the application.
     * @param string $web Base URL of the web root.
     */
    private function configuration(string $webroot, string $web): DevelopmentConfiguration|ProductionConfiguration
    {
        $devServerUrl = self::devServerUrl($webroot);

        if ($devServerUrl !== '') {
            return DevelopmentConfiguration::create(
                $devServerUrl,
                inlineModuleProviders: array_map(
                    static fn(string $class): InlineModuleProviderInterface => new $class(),
                    $this->inlineModuleProviders,
                ),
            );
        }

        return ProductionConfiguration::create("{$webroot}/" . self::MANIFEST_FILE, "{$web}/build");
    }

    /**
     * Returns the address of the running Vite development server, or an empty string when it does not run.
     */
    private static function devServerUrl(string $webroot): string
    {
        return trim(self::read("{$webroot}/" . self::HOT_FILE) ?? '');
    }

    /**
     * Returns the properties of an identity the clients may receive.
     *
     * @return array<array-key, mixed>
     */
    private static function identity(IdentityInterface $identity): array
    {
        return $identity instanceof Arrayable
            ? $identity->toArray(self::IDENTITY_FIELDS)
            : ['id' => $identity->getId()];
    }

    /**
     * Returns the content of a file, or `null` when it does not exist or cannot be read.
     *
     * The file is opened directly instead of being tested first, so the stat cache of PHP is never consulted: a worker
     * that serves many requests in one process sees the files Vite writes and removes in the meantime.
     */
    private static function read(string $path): string|null
    {
        // a missing file is the expected state of both files, so the warning of the failed open is not wanted.
        $content = @file_get_contents($path);

        return $content === false ? null : $content;
    }

    /**
     * Returns the props every page receives, each resolved when a page is rendered.
     *
     * - `accountRoutes`: the `index`, `login`, `logout` and `signup` routes of the account pages, as
     *   `Navigation::accountRoutes()` of the starter returns them: `null` for a route no extension declares;
     * - `appName`: the application name;
     * - `auth`: whether the visitor is a guest, and {@see IDENTITY_FIELDS} of the signed-in identity;
     * - `canAccessDebug`: whether the debugger accepts the visitor;
     * - `csrfToken`: the CSRF token of the current request, which the clients send in the `X-CSRF-Token` header; it
     *   changes when the visitor signs in, without a full page load; `null` when the request validates the header only;
     * - `navigation`: the entries of the main navigation, as `Navigation::items()` of the starter decides them.
     *
     * @return array<string, \Closure(): mixed>
     */
    private static function sharedProps(Application $app): array
    {
        return [
            'accountRoutes' => static function (): array {
                $routes = Navigation::accountRoutes();

                return [
                    'index' => $routes->index,
                    'login' => $routes->login,
                    'logout' => $routes->logout,
                    'signup' => $routes->signup,
                ];
            },
            'appName' => static fn(): string => $app->name,
            'auth' => static function () use ($app): array {
                $identity = $app->getUser()->getIdentity();

                return [
                    'isGuest' => $identity === null,
                    'user' => $identity === null ? null : self::identity($identity),
                ];
            },
            'canAccessDebug' => static fn(): bool => self::canAccessDebug($app),
            'csrfToken' => static fn(): string|null => $app->getRequest()->getCsrfToken(),
            'navigation' => static fn(): array => Navigation::items($app->getUser()),
        ];
    }

    /**
     * Returns the asset version: it changes with every build, and when the Vite development server starts or stops, so
     * an open page loads again with the assets that are served now.
     */
    private static function version(string $webroot): string
    {
        $devServerUrl = self::devServerUrl($webroot);

        if ($devServerUrl !== '') {
            return hash('xxh128', "dev:{$devServerUrl}");
        }

        $manifest = self::read("{$webroot}/" . self::MANIFEST_FILE);

        return $manifest === null ? '' : hash('xxh128', $manifest);
    }

    /**
     * Returns the absolute path of the web root.
     *
     * A worker started as `php public/index.php`, as RoadRunner starts it, has a relative entry script and so a relative
     * `@webroot`; the Vite configuration needs an absolute path.
     *
     * @throws InvalidConfigException if the web root does not exist.
     */
    private static function webroot(): string
    {
        $alias = Yii::getAlias('@webroot');
        $webroot = realpath($alias);

        if ($webroot === false) {
            throw new InvalidConfigException(
                "The web root '{$alias}' does not exist.",
            );
        }

        return $webroot;
    }
}
