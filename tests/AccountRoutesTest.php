<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\usecases\shared\view\AccountRoutes;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use yii\web\IdentityInterface;
use yii2\framework\starter\frontend\tests\Provider\AccountRoutesProvider;
use yii2\framework\starter\frontend\tests\support\{AdministratorAccess, MemberIdentity, NamelessIdentity, WebTestCase};

use function preg_match_all;

/**
 * Functional tests for the menu of the `bootstrap` layer: each account link follows its route of {@see AccountRoutes},
 * and a route no extension declares has none.
 *
 * {@see AccountRoutesProvider} for test case data providers.
 */
final class AccountRoutesTest extends WebTestCase
{
    /**
     * @param array<string, string> $routes
     * @param list<string> $links
     */
    #[DataProviderExternal(AccountRoutesProvider::class, 'guest')]
    public function testGuestGetsALinkForEachDeclaredRoute(array $routes, array $links): void
    {
        self::assertSame(
            $links,
            self::accountLinks($this->aboutPage($routes)),
            'Only the sign-up and sign-in routes that are declared must be linked, once each.',
        );
    }

    public function testIdentityWithANameIsNamedInTheLogoutButton(): void
    {
        self::assertStringContainsString(
            '<button type="submit" class="site-login">Logout (admin)</button>',
            $this->aboutPage(['logout' => '/account/logout'], MemberIdentity::findIdentity(1)),
            'The label must hold the user name.',
        );
    }

    public function testIdentityWithoutANameGetsAPlainLogoutLabel(): void
    {
        self::assertStringContainsString(
            '<button type="submit" class="site-login">Logout</button>',
            $this->aboutPage(['logout' => '/account/logout'], new NamelessIdentity(1)),
            'The label must hold no empty name.',
        );
    }

    public function testProjectWithoutAccountsShowsNoAccountEntry(): void
    {
        self::assertDoesNotMatchRegularExpression(
            '~Sign up|Login|Logout|"/account/|"/user/~',
            (string) $this->request('GET', '/site/about')->content,
            'No account entry may be drawn.',
        );
    }

    /**
     * @param array<string, string> $routes
     * @param list<string> $links
     */
    #[DataProviderExternal(AccountRoutesProvider::class, 'administrator')]
    public function testSignedInAdministratorGetsALinkForEachDeclaredRoute(array $routes, array $links): void
    {
        self::assertSame(
            $links,
            self::accountLinks($this->aboutPage($routes, MemberIdentity::findIdentity(1))),
            'Only the account list and the sign-out routes that are declared must be linked.',
        );
    }

    /**
     * Returns the about page of an application that declares the routes, for a guest or a signed-in identity.
     *
     * @param array<string, string> $routes
     */
    private function aboutPage(array $routes, IdentityInterface|null $identity = null): string
    {
        self::$extensions[] = [
            'components' => [
                'user' => [
                    'accessChecker' => AdministratorAccess::class,
                    ...($identity === null ? [] : ['identity' => $identity]),
                ],
            ],
            'container' => ['definitions' => [AccountRoutes::class => $routes]],
        ];

        return (string) $this->request('GET', '/site/about')->content;
    }

    /**
     * Returns the address of every account link and form of a page, in document order.
     *
     * @return list<string>
     */
    private static function accountLinks(string $content): array
    {
        preg_match_all('~(?:href|action)="(/account/[^"]*)"~', $content, $matches);

        return $matches[1];
    }
}
