<?php

declare(strict_types=1);

/** @var \Symplify\EasyCodingStandard\Configuration\ECSConfigBuilder $ecsConfigBuilder */
$ecsConfigBuilder = require __DIR__ . '/vendor/php-forge/coding-standard/src/ecs-83.php';

return $ecsConfigBuilder->withPaths(
    [
        __DIR__ . '/lib',
        __DIR__ . '/layers/bootstrap/config',
        __DIR__ . '/layers/bootstrap/src',
            __DIR__ . '/layers/inertia/src',
            __DIR__ . '/layers/inertia-react/config',
            __DIR__ . '/layers/inertia-vue/config',
        __DIR__ . '/tests',
    ],
);
