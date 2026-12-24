<?php

declare(strict_types=1);

/**
 * Stands for the `config/extensions/<name>.php` file of an extension that brings accounts, such as
 * `yii2-extensions/user`: the identity, the access rules, the account links and the pages behind them.
 */

use app\usecases\shared\view\AccountRoutes;
use yii2\framework\starter\frontend\tests\support\{AccountController, AdministratorAccess, MemberIdentity};

return [
    'components' => [
        'user' => [
            'accessChecker' => AdministratorAccess::class,
            'identityClass' => MemberIdentity::class,
            'loginUrl' => ['/account/login'],
        ],
    ],
    'container' => [
        'definitions' => [
            AccountRoutes::class => [
                'index' => '/account/admin',
                'indexPermission' => 'viewUsers',
                'login' => '/account/login',
                'logout' => '/account/logout',
                'signup' => '/account/register',
            ],
        ],
    ],
    'controllerMap' => [
        'account' => AccountController::class,
    ],
];
