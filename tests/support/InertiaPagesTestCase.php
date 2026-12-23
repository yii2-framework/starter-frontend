<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use app\usecases\shared\user\User;
use app\usecases\shared\view\InertiaViewRenderer;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use RuntimeException;
use yii\helpers\ArrayHelper;
use yii2\framework\starter\frontend\tests\Provider\InertiaPagesProvider;

use function array_diff;
use function array_key_exists;
use function array_values;
use function hash;
use function is_array;
use function json_decode;
use function preg_match;
use function str_contains;

/**
 * Functional tests for an Inertia layer: the actions of the starter render their views through
 * {@see InertiaViewRenderer} as Inertia pages, as full HTML documents and as Inertia visits.
 *
 * {@see InertiaPagesProvider} for test case data providers.
 */
abstract class InertiaPagesTestCase extends InertiaTestCase
{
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

    public function testAdministratorGetsTheUsersPageAndTheUsersEntry(): void
    {
        $this->login('admin', 'admin');

        // other tests of the class add users, so the list is filtered.
        $page = $this->inertia('GET', '/user/index?UserSearch%5Busername%5D=admin&sort=-username');

        self::assertSame(
            [
                'User/Index',
                ['admin'],
                ['totalCount' => 1, 'pageSize' => 10, 'currentPage' => 1, 'pageCount' => 1],
                ['attributes' => ['username' => SORT_DESC]],
                ['username' => 'admin', 'email' => null, 'status' => null],
                ['created_at', 'email', 'id', 'status', 'username'],
                ['isGuest' => false, 'user' => ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com']],
            ],
            [
                self::at($page, 'component'),
                [self::at($page, 'props.users.0.username')],
                self::at($page, 'props.pagination'),
                self::at($page, 'props.sort'),
                self::at($page, 'props.filters'),
                self::keysAt($page, 'props.users.0'),
                self::at($page, 'props.auth'),
            ],
            'The users page should list the users with their pagination, sort order and filters.',
        );
        self::assertContains(
            ['label' => 'Users', 'route' => '/user/index'],
            (array) self::at($page, 'props.navigation'),
            "Navigation must offer the 'Users' entry.",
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

    public function testLoginWithANestedFormBodyRedirectsAndSignsTheUserIn(): void
    {
        $status = $this->login('admin', 'admin');

        $page = $this->inertia('GET', '/');

        self::assertSame(
            [302, ['isGuest' => false, 'user' => ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com']]],
            [$status, self::at($page, 'props.auth')],
            'The login should redirect and the next page should carry the user.',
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

    public function testSignedInUserWithoutThePermissionGetsTheForbiddenErrorPage(): void
    {
        $this->createUser('member', User::STATUS_ACTIVE);
        $this->login('member', 'member-password');

        $response = $this->request('GET', '/user/index', [], self::inertiaHeaders());

        $page = json_decode((string) $response->content, true);

        self::assertSame(
            [403, 'Site/Error', 403],
            [
                $response->statusCode,
                is_array($page) ? self::at($page, 'component') : null,
                is_array($page) ? self::at($page, 'props.status') : null,
            ],
            'The error page component should carry the forbidden status.',
        );
    }

    public function testTokenPagesCarryTheirToken(): void
    {
        // a verification link is for an account that is not active yet, a password reset link for an active one.
        $pending = $this->createUser('pending', User::STATUS_INACTIVE);
        $active = $this->createUser('active', User::STATUS_ACTIVE);

        $verify = $this->inertia('GET', "/user/verify-email?token={$pending->verification_token}");
        $reset = $this->inertia('GET', "/user/reset-password?token={$active->password_reset_token}");

        self::assertSame(
            [
                ['User/VerifyEmail', $pending->verification_token],
                ['User/ResetPassword', $active->password_reset_token],
            ],
            [
                [self::at($verify, 'component'), self::at($verify, 'props.token')],
                [self::at($reset, 'component'), self::at($reset, 'props.token')],
            ],
            'Each page should carry the token of its link.',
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
     * Creates a user with a password of `<username>-password` and fresh verification and password reset tokens.
     */
    private function createUser(string $username, int $status): User
    {
        self::createApplication();

        $user = new User();

        $user->username = $username;
        $user->email = "{$username}@example.com";
        $user->status = $status;

        $user->setPassword("{$username}-password");
        $user->generateAuthKey();
        $user->generateEmailVerificationToken();
        $user->generatePasswordResetToken();

        if (!$user->save()) {
            throw new RuntimeException(
                "Unable to create the user '{$username}'.",
            );
        }

        return $user;
    }

    /**
     * Posts the login form as the Inertia client of the layer posts it, a nested `LoginForm` object, and returns the
     * status of the response.
     */
    private function login(string $username, string $password): int
    {
        return $this->request(
            'POST',
            '/user/login',
            ['LoginForm' => ['username' => $username, 'password' => $password, 'rememberMe' => false]],
            self::inertiaHeaders(),
        )->statusCode;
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
