<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use yii2\framework\starter\frontend\tests\support\InertiaPagesTestCase;

/**
 * Functional tests for the `inertia-vue` layer: the starter with its root view and
 * `layers/inertia-vue/config/extensions/frontend.php`.
 */
final class InertiaVuePagesTest extends InertiaPagesTestCase
{
    protected static function entrypoint(): string
    {
        return 'resources/js/app.js';
    }

    protected static function layer(): string
    {
        return 'inertia-vue';
    }

    protected static function reactRefresh(): bool
    {
        return false;
    }
}
