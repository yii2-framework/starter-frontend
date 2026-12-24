<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use app\usecases\shared\view\InertiaViewRenderer;
use PHPUnit\Framework\Attributes\{DataProviderExternal, RunInSeparateProcess};
use yii\debug\Module as DebugModule;
use yii\helpers\ArrayHelper;
use yii2\framework\starter\frontend\tests\Provider\InertiaPagesProvider;

use function array_diff;
use function array_key_exists;
use function array_values;
use function class_exists;
use function hash;
use function is_array;
use function json_decode;
use function preg_match;
use function spl_autoload_functions;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function str_contains;
use function str_starts_with;

/**
 * Functional tests for an Inertia layer: the actions of the starter render their views through
 * {@see InertiaViewRenderer} as Inertia pages, as full HTML documents and as Inertia visits.
 *
 * {@see InertiaPagesProvider} for test case data providers.
 */
abstract class InertiaPagesTestCase extends InertiaTestCase
{
    /**
     * Entries of the navigation every visitor gets.
     */
    private const array NAVIGATION = [
        ['label' => 'About', 'route' => '/site/about'],
        ['label' => 'Contact', 'route' => '/site/contact'],
    ];
    /**
     * Shared props every page carries.
     */
    private const array SHARED_PROPS = [
        'accountRoutes',
        'appName',
        'auth',
        'canAccessDebug',
        'csrfToken',
        'errors',
        'navigation',
    ];

    public function testAdministratorGetsTheUsersEntryAndTheAccountRoutes(): void
    {
        $page = $this->homePageAfterSignIn(1);

        self::assertSame(
            [
                ['isGuest' => false, 'user' => ['email' => 'admin@example.com', 'id' => 1, 'username' => 'admin']],
                [
                    'index' => '/account/admin',
                    'login' => '/account/login',
                    'logout' => '/account/logout',
                    'signup' => '/account/register',
                ],
                [...self::NAVIGATION, ['label' => 'Users', 'route' => '/account/admin']],
            ],
            [
                self::at($page, 'props.auth'),
                self::at($page, 'props.accountRoutes'),
                self::at($page, 'props.navigation'),
            ],
            'The user, the declared routes and the account list should be set.',
        );
    }

    public function testAjaxRequestThatIsNotAnInertiaVisitGetsThePlainTextError(): void
    {
        $response = $this->request('GET', '/missing-page', [], ['X-Requested-With' => 'XMLHttpRequest']);

        self::assertSame(
            [404, 'Not Found (#404): Page not found.'],
            [$response->statusCode, $response->content],
            'Body must be the plain-text summary with the status of the error.',
        );
    }

    public function testContactPageCarriesTheSupportAddressOfTheParameters(): void
    {
        self::assertSame(
            'support@example.com',
            self::at($this->inertia('GET', '/site/contact'), 'props.supportEmail'),
            'The address must come from the parameters of the starter.',
        );
    }

    public function testFlashMessageArrivesOnceInTheTopLevelFlashField(): void
    {
        $post = $this->request(
            'POST',
            '/site/contact',
            [
                'ContactForm' => [
                    'name' => 'Tester',
                    'email' => 'tester@example.com',
                    'phone' => '(555) 123-4567',
                    'subject' => 'Hello',
                    'body' => 'A message.',
                ],
            ],
            self::inertiaHeaders(),
        );

        $first = $this->inertia('GET', '/site/contact');
        $second = $this->inertia('GET', '/site/contact');

        self::assertSame(
            [
                302,
                ['success' => 'Thank you for contacting us. We will respond to you as soon as possible.'],
                false,
            ],
            [$post->statusCode, self::at($first, 'flash'), array_key_exists('flash', $second)],
            'The flash message should reach the next page only, outside its props.',
        );
        self::assertNotContains(
            'flash',
            self::keysAt($first, 'props'),
            'Flash messages must not be props.',
        );
    }

    public function testFullPageVisitRendersTheRootViewWithTheBuiltAssets(): void
    {
        $response = $this->request('GET', '/');

        $html = (string) $response->content;

        self::assertSame(
            200,
            $response->statusCode,
            'A full page visit must succeed.',
        );
        self::assertSame(
            1,
            preg_match('~<div id="app">\s*<script type="application/json">\{"component":"Site\\\\/Index"~', $html),
            'Root element must hold the page object.',
        );
        self::assertStringContainsString(
            '<script type="module" src="/build/' . self::ASSET_SCRIPT . '">',
            $html,
            'The built script must be loaded.',
        );
        self::assertStringContainsString(
            '<link href="/build/' . self::ASSET_STYLESHEET . '" rel="stylesheet">',
            $html,
            'The built stylesheet must be loaded.',
        );
        self::assertStringNotContainsString(
            'localhost:5173',
            $html,
            'The development server must not be used without the hot file.',
        );
    }

    public function testGuestOfAProjectWithoutAccountsGetsNoAccountRouteAndNoAccountEntry(): void
    {
        $page = $this->inertia('GET', '/');

        self::assertSame(
            [['index' => null, 'login' => null, 'logout' => null, 'signup' => null], self::NAVIGATION],
            [self::at($page, 'props.accountRoutes'), self::at($page, 'props.navigation')],
            "Every route must be 'null' and no account entry offered.",
        );
    }

    #[DataProviderExternal(InertiaPagesProvider::class, 'guestPages')]
    public function testGuestPageRendersItsPageComponentWithTheSharedProps(string $uri, string $component): void
    {
        $page = $this->inertia('GET', $uri);

        self::assertSame(
            [$component, $uri, hash('xxh128', static::buildManifest()), ['isGuest' => true, 'user' => null]],
            [
                self::at($page, 'component'),
                self::at($page, 'url'),
                self::at($page, 'version'),
                self::at($page, 'props.auth'),
            ],
            'The page component, the URL, the asset version and the guest should be set.',
        );
        self::assertSame(
            [],
            array_values(array_diff(self::SHARED_PROPS, self::keysAt($page, 'props'))),
            'Every shared prop must be present.',
        );
    }

    public function testHomePageCarriesTheRequestedSliceOfTheScrollDemonstration(): void
    {
        $first = $this->inertia('GET', '/');
        $last = $this->inertia('GET', '/?protocol=99');

        self::assertSame(
            [
                [1, 2, 3],
                1,
                3,
                9,
                [7, 8, 9],
                3,
                ['framework', 'php', 'requestId', 'servedAt'],
            ],
            [
                ArrayHelper::getColumn((array) self::at($first, 'props.protocolFeed.data'), 'id', false),
                self::at($first, 'props.protocolFeed.page'),
                self::at($first, 'props.protocolFeed.pages'),
                self::at($first, 'props.protocolFeed.total'),
                ArrayHelper::getColumn((array) self::at($last, 'props.protocolFeed.data'), 'id', false),
                self::at($last, 'props.protocolFeed.page'),
                self::keysAt($first, 'props.runtime'),
            ],
            'The first and the last slice and the runtime details should be set.',
        );
    }

    public function testHotFileLoadsTheClientFromTheDevelopmentServer(): void
    {
        self::writeFile(static::webroot() . '/hot', "http://localhost:5173\n");

        $html = (string) $this->request('GET', '/')->content;

        self::assertStringContainsString(
            '<script type="module" src="http://localhost:5173/@vite/client">',
            $html,
            'The Vite client must be loaded from the development server.',
        );
        self::assertStringContainsString(
            '<script type="module" src="http://localhost:5173/' . static::entrypoint() . '">',
            $html,
            'The entry point must be loaded from the development server.',
        );
        self::assertSame(
            static::reactRefresh(),
            str_contains($html, 'http://localhost:5173/@react-refresh'),
            'The React Refresh preamble must be loaded only by the React layer.',
        );
        self::assertStringNotContainsString(
            '/build/' . self::ASSET_SCRIPT,
            $html,
            'The built script must not be loaded.',
        );
    }

    public function testInertiaVisitToAMissingPageRendersTheErrorComponentWithItsStatus(): void
    {
        $response = $this->request('GET', '/missing-page', [], self::inertiaHeaders());

        $page = json_decode((string) $response->content, true);

        self::assertSame(
            [
                404,
                'true',
                'Site/Error',
                ['message' => 'Page not found.', 'name' => 'Not Found (#404)', 'status' => 404],
            ],
            [
                $response->statusCode,
                $response->getHeaders()->get('X-Inertia'),
                is_array($page) ? self::at($page, 'component') : null,
                is_array($page) ? self::withoutShared((array) self::at($page, 'props')) : null,
            ],
            'The error page component should carry the status, the name and the message.',
        );
    }

    public function testMissingPageOnAFullVisitRendersTheErrorComponentInTheRootView(): void
    {
        $response = $this->request('GET', '/missing-page');

        self::assertSame(
            404,
            $response->statusCode,
            'Status must be the one of the error.',
        );
        self::assertStringContainsString(
            '{"component":"Site\/Error"',
            (string) $response->content,
            'Root view must hold the error page component.',
        );
    }

    #[RunInSeparateProcess]
    public function testProjectWithoutTheDebuggerPackageGetsNoDebuggerOptions(): void
    {
        // the package is a development requirement here: no autoloader of this process finds its classes, whether
        // Composer maps them by prefix or, optimized, by class.
        foreach (spl_autoload_functions() as $loader) {
            spl_autoload_unregister($loader);
            spl_autoload_register(
                static function (string $class) use ($loader): void {
                    if (!str_starts_with($class, 'PHPForge\\Debug\\') && !str_starts_with($class, 'yii\\debug\\')) {
                        $loader($class);
                    }
                },
            );
        }

        $installed = class_exists(DebugModule::class);
        $page = $this->inertia('GET', '/');

        self::assertSame(
            [false, [], false],
            [$installed, self::config()['modules'] ?? null, self::at($page, 'props.canAccessDebug')],
            'The page should render, without a debugger and without options for one.',
        );
    }

    public function testSignedInUserWithoutThePermissionGetsNoUsersEntry(): void
    {
        $page = $this->homePageAfterSignIn(2);

        self::assertSame(
            ['member', self::NAVIGATION],
            [self::at($page, 'props.auth.user.username'), self::at($page, 'props.navigation')],
            'Only the entries of every visitor should be offered.',
        );
    }

    public function testUndeclaredDebuggerIsNotOfferedAlthoughItsPackageIsInstalled(): void
    {
        $page = $this->inertia('GET', '/');

        self::assertSame(
            [true, false],
            [
                ArrayHelper::keyExists('debug', (array) (self::config()['modules'] ?? [])),
                self::at($page, 'props.canAccessDebug'),
            ],
            'Options for a debugger that no file declares must not break a page.',
        );
    }

    public function testValidationErrorsOfANestedFormBodyArriveInTheErrorsProp(): void
    {
        $this->request('POST', '/site/contact', ['ContactForm' => ['name' => 'Tester']], self::inertiaHeaders());

        $page = $this->inertia('GET', '/site/contact');

        self::assertSame(
            ['body', 'email', 'phone', 'subject'],
            self::keysAt($page, 'props.errors'),
            'Every missing field must have an error, and the loaded name none.',
        );
    }

    /**
     * Returns whether the layer loads the React Refresh preamble while the development server runs.
     */
    abstract protected static function reactRefresh(): bool;

    /**
     * Signs in at the account pages of `tests/support/accounts.php` and returns the home page.
     *
     * @return array<string, mixed>
     */
    private function homePageAfterSignIn(int $id): array
    {
        /** @var array<string, mixed> $accounts */
        $accounts = require __DIR__ . '/accounts.php';

        self::$extensions[] = $accounts;

        $this->request('POST', "/account/login?id={$id}", [], self::inertiaHeaders());

        return $this->inertia('GET', '/');
    }

    /**
     * Returns the props of a page without the shared props.
     *
     * @param array<array-key, mixed> $props
     *
     * @return array<array-key, mixed>
     */
    private static function withoutShared(array $props): array
    {
        foreach (self::SHARED_PROPS as $name) {
            unset($props[$name]);
        }

        return $props;
    }
}
