<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use app\usecases\shared\view\{InertiaViewRenderer, PhpViewRenderer};
use yii2\framework\starter\frontend\bootstrap\Bootstrap;
use yii2\framework\starter\frontend\inertia\{Bootstrap as InertiaBootstrap, ReactRefreshPreambleProvider};
use yii2\framework\starter\frontend\tests\LayerConfigTest;

/**
 * Data provider for {@see LayerConfigTest} test cases.
 *
 * Provides each layer with the glue class it adds to the `bootstrap` list and the renderer its project ends with.
 */
final class LayerConfigProvider
{
    /**
     * @return array<string, array{string, array<string, mixed>|string, string}>
     */
    public static function layers(): array
    {
        return [
            'bootstrap' => ['bootstrap', Bootstrap::class, PhpViewRenderer::class],
            'inertia-react' => [
                'inertia-react',
                [
                    'class' => InertiaBootstrap::class,
                    '__construct()' => [
                        'entrypoint' => 'resources/js/app.jsx',
                        'inlineModuleProviders' => [ReactRefreshPreambleProvider::class],
                    ],
                ],
                InertiaViewRenderer::class,
            ],
            'inertia-vue' => [
                'inertia-vue',
                [
                    'class' => InertiaBootstrap::class,
                    '__construct()' => ['entrypoint' => 'resources/js/app.js'],
                ],
                InertiaViewRenderer::class,
            ],
        ];
    }
}
