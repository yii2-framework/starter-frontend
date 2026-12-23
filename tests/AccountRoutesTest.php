<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\usecases\shared\view\AccountRoutes;
use yii\web\IdentityInterface;
use yii2\framework\starter\frontend\tests\support\{NamelessIdentity, WebTestCase};

use function substr_count;

/**
 * Functional tests for the menu of the `bootstrap` layer when another layer replaces the account pages: the links
 * follow {@see AccountRoutes}, and the identity may have no user name.
 */
final class AccountRoutesTest extends WebTestCase
{
    /**
     * Identity signed in for the requests of the test, or `null` for a guest.
     */
    private static IdentityInterface|null $identity = null;

    public function testGuestLinksFollowTheAccountRoutes(): void
    {
        $content = (string) $this->request('GET', '/site/about')->content;

        self::assertStringContainsString(
            'href="/account/register">Sign up</a>',
            $content,
            'Sign up must point to the declared route.',
        );
        self::assertStringContainsString(
            'href="/account/login">Login</a>',
            $content,
            'Login must point to the declared route.',
        );
        self::assertSame(
            1,
            substr_count($content, 'href="/account/login"'),
            'The account entries must not repeat in the navigation.',
        );
        self::assertStringNotContainsString(
            '"/user/',
            $content,
            'No link to the replaced pages may remain.',
        );
    }

    public function testSignedInIdentityWithoutANameGetsAPlainLogoutLabel(): void
    {
        self::$identity = new NamelessIdentity(1);

        $content = (string) $this->request('GET', '/site/about')->content;

        self::assertStringContainsString(
            '<form class="site-logout" action="/account/logout" method="post">',
            $content,
            'The form must post to the declared route.',
        );
        self::assertStringContainsString(
            '<button type="submit" class="site-login">Logout</button>',
            $content,
            'The label must hold no empty name.',
        );
        self::assertStringContainsString(
            'href="/account/admin"',
            $content,
            'The users entry must point to the declared route.',
        );
        self::assertStringNotContainsString(
            '"/user/',
            $content,
            'No link to the replaced pages may remain.',
        );
    }

    protected static function config(): array
    {
        $config = parent::config();

        /** @var array{user: array<string, mixed>} $components */
        $components = $config['components'] ?? [];
        /** @var array{definitions: array<string, mixed>} $container */
        $container = $config['container'] ?? [];

        if (self::$identity !== null) {
            $components['user']['identity'] = self::$identity;
        }

        $container['definitions'][AccountRoutes::class] = [
            'index' => '/account/admin',
            'login' => '/account/login',
            'logout' => '/account/logout',
            'signup' => '/account/register',
        ];

        $config['components'] = $components;
        $config['container'] = $container;

        return $config;
    }

    protected function tearDown(): void
    {
        self::$identity = null;

        parent::tearDown();
    }
}
