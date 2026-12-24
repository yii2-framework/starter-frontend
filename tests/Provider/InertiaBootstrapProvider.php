<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use yii\debug\Module;
use yii2\framework\starter\frontend\tests\InertiaBootstrapTest;

/**
 * Data provider for {@see InertiaBootstrapTest} test cases.
 *
 * Provides the modules of an application, with whether its pages offer the debugger to the address `10.0.0.5`.
 */
final class InertiaBootstrapProvider
{
    /**
     * @return array<string, array{array<string, mixed>, bool}>
     */
    public static function debuggers(): array
    {
        return [
            'allowed address' => [['debug' => ['class' => Module::class, 'allowedIPs' => ['10.0.0.*']]], true],
            'class under its other key' => [
                ['debug' => ['__class' => Module::class, 'allowedIPs' => ['10.0.0.*']]],
                true,
            ],
            'no debugger' => [[], false],
            'only options' => [['debug' => ['allowedIPs' => ['10.0.0.*']]], false],
            'refused address' => [['debug' => ['class' => Module::class, 'allowedIPs' => ['10.0.1.1']]], false],
        ];
    }
}
