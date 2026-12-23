<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use HttpSoft\Message\{ResponseFactory, ServerRequest, StreamFactory, Uri};
use Psr\Http\Message\{ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface};
use RuntimeException;
use Yii;
use yii\inertia\Manager;
use yii2\extensions\psrbridge\http\Application;
use yii2\framework\starter\frontend\tests\support\InertiaTestCase;

use function explode;
use function hash;
use function ini_get;
use function ini_set;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function parse_str;
use function str_contains;
use function trim;
use function unlink;
use function urldecode;

/**
 * Worker tests for the `inertia-react` layer: one `yii2-extensions/psr-bridge` application serves several sequential
 * requests of two visitors in one process, as FrankenPHP in worker mode and RoadRunner do, with CSRF validation on.
 *
 * Nothing of one request may reach the next: shared props, the signed-in user, the CSRF token, the flash messages and
 * the asset version, which follows the files Vite writes between requests.
 */
final class InertiaWorkerTest extends InertiaTestCase
{
    /**
     * @var Application<\app\usecases\shared\user\User>|null
     */
    private Application|null $app = null;
    /**
     * Cookies of each visitor, by name.
     *
     * @var array<string, array<string, string>>
     */
    private array $cookies = [];
    private string $sessionCookies = '';

    public function testCsrfTokenIsCheckedAndRotatedOnSignIn(): void
    {
        $token = $this->token('first', '/user/login');

        $login = ['LoginForm' => ['username' => 'admin', 'password' => 'admin', 'rememberMe' => false]];

        $withoutHeader = $this->handle('first', 'POST', '/user/login', $login)->getStatusCode();
        $withHeader = $this->handle('first', 'POST', '/user/login', $login, ['X-CSRF-Token' => $token])->getStatusCode();

        $rotated = $this->token('first', '/');

        $stale = $this->handle('first', 'POST', '/user/logout', [], ['X-CSRF-Token' => $token])->getStatusCode();
        $current = $this->handle('first', 'POST', '/user/logout', [], ['X-CSRF-Token' => $rotated])->getStatusCode();

        self::assertSame(
            [400, 302, true, 400, 302],
            [$withoutHeader, $withHeader, $rotated !== $token, $stale, $current],
            'A post needs the header with the token of the current page, which changes on sign in.',
        );
    }

    public function testFlashMessageReachesOnlyTheNextPageOfItsVisitor(): void
    {
        $token = $this->token('first', '/site/contact');

        $this->handle(
            'first',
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
            ['X-CSRF-Token' => $token],
        );

        $other = $this->page('second', '/site/contact');
        $next = $this->page('first', '/site/contact');
        $after = $this->page('first', '/site/contact');

        self::assertSame(
            [false, true, false],
            [
                self::at($other, 'flash.success') !== null,
                self::at($next, 'flash.success') !== null,
                self::at($after, 'flash.success') !== null,
            ],
            'Only the next page of the visitor who posted should carry the flash message.',
        );
    }

    public function testSharedPropsAndTheSignedInUserDoNotReachTheNextRequest(): void
    {
        $token = $this->token('first', '/user/login');

        $this->handle(
            'first',
            'POST',
            '/user/login',
            ['LoginForm' => ['username' => 'admin', 'password' => 'admin', 'rememberMe' => false]],
            ['X-CSRF-Token' => $token],
        );

        $admin = $this->page('first', '/', ['X-Share' => 'leak']);
        $guest = $this->page('second', '/');

        self::assertSame(
            ['leak', 'admin', null, true, null],
            [
                self::at($admin, 'props.shared'),
                self::at($admin, 'props.auth.user.username'),
                self::at($guest, 'props.shared'),
                self::at($guest, 'props.auth.isGuest'),
                self::at($guest, 'props.auth.user'),
            ],
            'The prop shared and the user signed in by one request must not reach the next visitor.',
        );
    }

    public function testSignOutFormSendsTheTokenInTheBody(): void
    {
        $token = $this->token('first', '/user/login');

        $this->handle(
            'first',
            'POST',
            '/user/login',
            ['LoginForm' => ['username' => 'admin', 'password' => 'admin', 'rememberMe' => false]],
            ['X-CSRF-Token' => $token],
        );

        $body = ['_csrf' => $this->token('first', '/')];

        // the form is not an Inertia visit, so its answer is a redirect the browser follows.
        $signOut = $this->handle('first', 'POST', '/user/logout', $body, inertia: false)->getStatusCode();

        self::assertSame(
            [302, true],
            [$signOut, self::at($this->page('first', '/'), 'props.auth.isGuest')],
            'The token of the page should be accepted as a form field and the visitor signed out.',
        );
    }

    public function testVersionAndDevelopmentServerFollowTheFilesBetweenRequests(): void
    {
        $built = self::at($this->page('first', '/'), 'version');

        self::writeFile(self::webroot() . '/hot', 'http://localhost:5173');

        // an open page still sends the version of the build, which no longer matches.
        $stale = $this->handle('first', 'GET', '/')->getStatusCode();
        $hotHtml = (string) $this->handle('first', 'GET', '/', inertia: false)->getBody();

        unlink(self::webroot() . '/hot');

        self::writeFile(self::webroot() . '/build/.vite/manifest.json', self::buildManifest() . "\n");

        $rebuilt = $this->handle('first', 'GET', '/', inertia: false);

        self::assertSame(
            [
                hash('xxh128', self::buildManifest()),
                409,
                true,
                true,
                false,
                true,
            ],
            [
                $built,
                $stale,
                str_contains($hotHtml, 'http://localhost:5173/resources/js/app.jsx'),
                str_contains($hotHtml, hash('xxh128', 'dev:http://localhost:5173')),
                str_contains((string) $rebuilt->getBody(), 'localhost:5173'),
                str_contains((string) $rebuilt->getBody(), hash('xxh128', self::buildManifest() . "\n")),
            ],
            'Each request should use the assets and the version the files describe at that moment.',
        );
    }

    protected static function entrypoint(): string
    {
        return 'resources/js/app.jsx';
    }

    protected static function layer(): string
    {
        return 'inertia-react';
    }

    protected function setUp(): void
    {
        parent::setUp();

        // the bridge sends the session cookie through the Yii response; PHP must not emit its own.
        $this->sessionCookies = (string) ini_get('session.use_cookies');

        ini_set('session.use_cookies', '0');

        $this->cookies = [];
        $this->app = new Application(self::workerConfig());
    }

    protected function tearDown(): void
    {
        $this->app = null;

        ini_set('session.use_cookies', $this->sessionCookies);

        parent::tearDown();
    }

    /**
     * Serves one request of a visitor and keeps the cookies the response sets for the next request of that visitor.
     *
     * @param string $visitor Name of the visitor, whose cookies the request carries.
     * @param array<string, mixed> $body Body sent as JSON, as the Inertia client sends a form.
     * @param array<string, string> $headers Headers added to those of an Inertia visit.
     * @param bool $inertia Whether the request is an Inertia visit; a full page visit otherwise.
     */
    private function handle(
        string $visitor,
        string $method,
        string $uri,
        array $body = [],
        array $headers = [],
        bool $inertia = true,
    ): ResponseInterface {
        if ($this->app === null) {
            throw new RuntimeException(
                'The worker is not started.',
            );
        }

        $url = new Uri("http://localhost{$uri}");

        parse_str($url->getQuery(), $query);

        $request = new ServerRequest(
            serverParams: [
                'REMOTE_ADDR' => '127.0.0.1',
                'REQUEST_METHOD' => $method,
                'SCRIPT_FILENAME' => self::scriptFile(),
                'SCRIPT_NAME' => '/index.php',
                'SERVER_NAME' => 'localhost',
                'SERVER_PORT' => '80',
            ],
            cookieParams: $this->cookies[$visitor] ?? [],
            queryParams: $query,
            method: $method,
            uri: $url,
            headers: [
                ...($inertia ? self::inertiaHeaders() : []),
                ...($body === [] ? [] : ['Content-Type' => 'application/json']),
                ...$headers,
            ],
            body: (new StreamFactory())->createStream($body === [] ? '' : (string) json_encode($body)),
        );

        $response = $this->app->handle($request);

        $this->app->finalize();

        foreach ($response->getHeader('Set-Cookie') as $cookie) {
            $pair = explode('=', explode(';', $cookie, 2)[0], 2);

            $this->cookies[$visitor][trim($pair[0])] = urldecode($pair[1] ?? '');
        }

        return $response;
    }

    /**
     * Serves an Inertia visit of a visitor and returns the page object.
     *
     * @param array<string, string> $headers Headers added to those of an Inertia visit.
     *
     * @return array<string, mixed>
     */
    private function page(string $visitor, string $uri, array $headers = []): array
    {
        $response = $this->handle($visitor, 'GET', $uri, [], $headers);

        $page = json_decode((string) $response->getBody(), true);

        if (!is_array($page)) {
            throw new RuntimeException(
                "The response to '{$uri}' is not an Inertia page: {$response->getStatusCode()}.",
            );
        }

        /** @var array<string, mixed> $page */
        return $page;
    }

    /**
     * Serves an Inertia visit of a visitor and returns the CSRF token of the page.
     */
    private function token(string $visitor, string $uri): string
    {
        $token = self::at($this->page($visitor, $uri), 'props.csrfToken');

        if (!is_string($token)) {
            throw new RuntimeException(
                "The page '{$uri}' carries no CSRF token.",
            );
        }

        return $token;
    }

    /**
     * Returns the configuration of the worker: the one of the suite with CSRF validation on, the PSR-17 factories, and
     * a handler that shares the `shared` prop when the request carries an `X-Share` header.
     *
     * @return array<string, mixed>
     */
    private static function workerConfig(): array
    {
        $config = self::config();

        /** @var array{request: array<string, mixed>, response: array<string, mixed>} $components */
        $components = $config['components'] ?? [];
        /** @var array{definitions: array<string, mixed>} $container */
        $container = $config['container'] ?? [];

        unset($components['response']);

        $components['request'] = [
            ...$components['request'],
            'enableCsrfValidation' => true,
            'scriptFile' => self::scriptFile(),
            'scriptUrl' => '/index.php',
        ];

        $config['components'] = $components;
        $config['container'] = [
            ...$container,
            'definitions' => [
                ...$container['definitions'],
                ResponseFactoryInterface::class => ResponseFactory::class,
                StreamFactoryInterface::class => StreamFactory::class,
            ],
        ];
        $config['on beforeAction'] = static function (): void {
            $value = Yii::$app->getRequest()->getHeaders()->get('X-Share');
            $manager = Yii::$app->get('inertia');

            if ($value !== null && $manager instanceof Manager) {
                $manager->share('shared', $value);
            }
        };

        return $config;
    }
}
