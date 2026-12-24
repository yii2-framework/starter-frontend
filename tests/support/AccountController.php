<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use Yii;
use yii\web\{Controller, Response};

/**
 * Signs a {@see MemberIdentity} in and out at the routes `tests/support/accounts.php` declares.
 */
final class AccountController extends Controller
{
    public function actionLogin(int $id = 1): Response
    {
        Yii::$app->getUser()->login(MemberIdentity::findIdentity($id));

        return $this->goHome();
    }

    public function actionLogout(): Response
    {
        Yii::$app->getUser()->logout();

        return $this->goHome();
    }
}
