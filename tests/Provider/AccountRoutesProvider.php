<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use yii2\framework\starter\frontend\tests\AccountRoutesTest;

/**
 * Data provider for {@see AccountRoutesTest} test cases.
 *
 * Provides the account routes an extension declares, with the links the menu shows for them.
 */
final class AccountRoutesProvider
{
    private const array ROUTES = [
        'index' => '/account/admin',
        'indexPermission' => 'viewUsers',
        'login' => '/account/login',
        'logout' => '/account/logout',
        'signup' => '/account/register',
    ];

    /**
     * @return array<string, array{array<string, string>, list<string>}>
     */
    public static function administrator(): array
    {
        return [
            'every route' => [self::ROUTES, ['/account/admin', '/account/logout']],
            'no route' => [[], []],
            'only the account list' => [
                ['index' => '/account/admin', 'indexPermission' => 'viewUsers'],
                ['/account/admin'],
            ],
            'the account list without its permission' => [['index' => '/account/admin'], []],
            'only the sign-out' => [['logout' => '/account/logout'], ['/account/logout']],
        ];
    }

    /**
     * @return array<string, array{array<string, string>, list<string>}>
     */
    public static function guest(): array
    {
        return [
            'every route' => [self::ROUTES, ['/account/register', '/account/login']],
            'no route' => [[], []],
            'only the sign-in' => [['login' => '/account/login'], ['/account/login']],
            'only the sign-up' => [['signup' => '/account/register'], ['/account/register']],
        ];
    }
}
