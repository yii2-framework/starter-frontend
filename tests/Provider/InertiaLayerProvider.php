<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use yii2\framework\starter\frontend\tests\{InertiaViewRendererTest, LayerConfigTest, ScaffoldManifestTest};

/**
 * Data provider for {@see InertiaViewRendererTest}, {@see LayerConfigTest} and {@see ScaffoldManifestTest} test cases.
 *
 * Provides the two Inertia layers with the entry point each one registers.
 */
final class InertiaLayerProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function entrypoints(): array
    {
        return [
            'inertia-react' => ['inertia-react', 'resources/js/app.jsx'],
            'inertia-vue' => ['inertia-vue', 'resources/js/app.js'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function names(): array
    {
        return [
            'inertia-react' => ['inertia-react'],
            'inertia-vue' => ['inertia-vue'],
        ];
    }
}
