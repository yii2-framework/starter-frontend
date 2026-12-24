<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use yii2\framework\starter\frontend\tests\support\InertiaPagesTestCase;

/**
 * Functional tests for the `inertia-react` layer: the starter with its root view and
 * `layers/inertia-react/config/extensions/frontend.php`.
 */
final class InertiaReactPagesTest extends InertiaPagesTestCase
{
    protected static function entrypoint(): string
    {
        return 'resources/js/app.jsx';
    }

    protected static function layer(): string
    {
        return 'inertia-react';
    }

    protected static function reactRefresh(): bool
    {
        return true;
    }
}
