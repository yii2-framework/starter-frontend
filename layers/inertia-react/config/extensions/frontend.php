<?php

declare(strict_types=1);

use app\usecases\shared\view\{InertiaViewRenderer, ViewRendererInterface};
use PHPForge\Debug\Capture\CapturePolicy;
use PHPForge\Inertia\Debug\{InertiaCollector, InertiaPanel};
use PHPForge\Vite\Debug\{ViteCollector, VitePanel};
use yii\debug\Module as DebugModule;
use yii2\framework\starter\frontend\inertia\{Bootstrap, ReactRefreshPreambleProvider};

// The `inertia-react` layer of `yii2-framework/starter-frontend`; `config/web.php` merges this file into the web
// configuration.
return [
    // registers the `inertia` and `vite` components, the shared props and the asset version, and loads the entry point
    // from the Vite development server while `npm run dev` runs, or from `public/build` otherwise.
    'bootstrap' => [
        [
            'class' => Bootstrap::class,
            '__construct()' => [
                'entrypoint' => 'resources/js/app.jsx',
                'inlineModuleProviders' => [ReactRefreshPreambleProvider::class],
            ],
        ],
    ],
    // every action renders its view as an Inertia page.
    'container' => [
        'definitions' => [
            ViewRendererInterface::class => InertiaViewRenderer::class,
        ],
    ],
    // options for the debugger another file declares, only where its package is installed: these classes need it.
    'modules' => class_exists(DebugModule::class) ? [
        'debug' => [
            'collectors' => [
                // the capture policy of the debugger redacts page props and URLs with its rules.
                'inertia' => static fn(CapturePolicy $policy): InertiaCollector => new InertiaCollector(
                    $policy->redact(...),
                    $policy->redactUrl(...),
                ),
                'vite' => ViteCollector::class,
            ],
            // collector ID => ID of the application component that emits its events.
            'dispatchers' => [
                'inertia' => 'inertia',
                'vite' => 'vite',
            ],
            'panels' => [
                'inertia' => InertiaPanel::class,
                'vite' => VitePanel::class,
            ],
        ],
    ] : [],
];
