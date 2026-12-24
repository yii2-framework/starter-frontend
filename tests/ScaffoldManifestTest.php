<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use PHPForge\Scaffold\Manifest\{FileMapping, ManifestExpander, ManifestLoader, ManifestSchema, ProviderManifest};
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use yii2\framework\starter\frontend\tests\Provider\InertiaLayerProvider;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_values;
use function dirname;
use function file_get_contents;
use function is_array;
use function json_decode;
use function json_encode;
use function preg_match;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Tests for the layers that `scaffold.json` declares, as `php-forge/scaffold` resolves and expands them and as a tool
 * that offers the choice between them reads them.
 *
 * {@see InertiaLayerProvider} for test case data providers.
 */
final class ScaffoldManifestTest extends TestCase
{
    private const string PACKAGE = 'yii2-framework/starter-frontend';
    private const string SHARED = 'layers/inertia/';

    public function testBootstrapIsTheOnlyRecommendedLayer(): void
    {
        $recommended = [];

        foreach (self::layers() as $name => $layer) {
            if (is_array($layer) && ($layer['recommended'] ?? null) === true) {
                $recommended[] = $name;
            }
        }

        self::assertSame(
            ['bootstrap'],
            $recommended,
            "Only 'bootstrap' must be marked 'recommended'.",
        );
    }

    public function testBootstrapLayerGetsNoneOfTheSharedInertiaFiles(): void
    {
        $manifest = self::manifest('bootstrap');

        self::assertSame(
            [[], ['require', 'config']],
            [
                array_values(
                    array_filter(
                        $manifest->mappings,
                        static fn(FileMapping $mapping): bool => str_starts_with($mapping->source, self::SHARED),
                    ),
                ),
                array_keys((array) self::loader()->contributions($manifest, self::root(), ['bootstrap'])),
            ],
            'The bootstrap layer must ship no shared Inertia file and contribute no script.',
        );
    }

    public function testEveryLayerHasASummaryAndNeedsNpm(): void
    {
        $tools = [];

        foreach (self::layers() as $name => $layer) {
            $tools[$name] = is_array($layer) && ($layer['summary'] ?? '') !== '' ? $layer['requires-tools'] ?? null : null;
        }

        self::assertSame(
            ['bootstrap' => ['npm'], 'inertia-react' => ['npm'], 'inertia-vue' => ['npm']],
            $tools,
            "Every layer must have a summary and require 'npm'.",
        );
    }

    public function testEveryLayerShipsOneConfigurationFileAndNoAccountPage(): void
    {
        $files = [];

        foreach (array_keys(self::layers()) as $layer) {
            foreach (self::manifest((string) $layer)->mappings as $mapping) {
                if (preg_match('~^config/|/user/~i', $mapping->destination) === 1) {
                    $files[$layer][] = $mapping->destination;
                }
            }
        }

        self::assertSame(
            [
                'bootstrap' => ['config/extensions/frontend.php'],
                'inertia-react' => ['config/extensions/frontend.php'],
                'inertia-vue' => ['config/extensions/frontend.php'],
            ],
            $files,
            'The configuration of a layer must be one file, and the account pages belong to their extension.',
        );
    }

    #[DataProviderExternal(InertiaLayerProvider::class, 'names')]
    public function testInertiaLayerContributesItsRequirementsAndTheBuildScript(string $layer): void
    {
        $contributions = self::loader()->contributions(self::manifest($layer), self::root(), [$layer]);

        self::assertSame(
            <<<JSON
            {
                "require": {
                    "php-forge/foxy": "^0.4",
                    "php-forge/vite": "^0.5",
                    "yii2-extensions/inertia": "^0.6"
                },
                "config": {
                    "allow-plugins": {
                        "php-forge/foxy": true
                    },
                    "foxy": {
                        "manager": "npm"
                    }
                },
                "scripts": {
                    "post-install-cmd": [
                        "npm run build --if-present"
                    ],
                    "post-update-cmd": [
                        "npm run build --if-present"
                    ]
                }
            }
            JSON,
            json_encode($contributions, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            'The layer must require the Inertia and Vite packages, use npm through Foxy and build after an install and an update.',
        );
    }

    #[DataProviderExternal(InertiaLayerProvider::class, 'entrypoints')]
    public function testInertiaLayerShipsTheSharedDirectoryAndItsOwnFiles(string $layer, string $entrypoint): void
    {
        $manifest = self::manifest($layer);

        $modes = [];
        $sources = [];

        foreach ($manifest->mappings as $mapping) {
            $modes[$mapping->destination] = $mapping->mode->value;
            $sources[$mapping->destination] = $mapping->source;
        }

        self::assertSame(
            [],
            array_diff(self::sharedFiles(), array_keys($sources)),
            'Every file of the shared directory must be shipped.',
        );
        self::assertSame(
            [
                ['yii2-framework/starter'],
                'append',
                'append',
                'replace',
                'replace',
                "layers/{$layer}/config/extensions/frontend.php",
                "layers/{$layer}/resources/views/app.php",
                "layers/{$layer}/{$entrypoint}",
                'layers/inertia/stubs/gitignore',
            ],
            [
                $manifest->extends,
                $modes['package.json'] ?? null,
                $modes['.gitignore'] ?? null,
                $modes['vite.config.js'] ?? null,
                $modes['config/extensions/frontend.php'] ?? null,
                $sources['config/extensions/frontend.php'] ?? null,
                $sources['resources/views/app.php'] ?? null,
                $sources[$entrypoint] ?? null,
                $sources['.gitignore'] ?? null,
            ],
            'The layer must extend the starter and ship its configuration file, root view, entry point and merged files.',
        );
    }

    /**
     * Returns the `layers` map of `scaffold.json`.
     *
     * @return array<array-key, mixed>
     */
    private static function layers(): array
    {
        $manifest = json_decode(
            (string) file_get_contents(self::root() . '/scaffold.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $layers = is_array($manifest) ? $manifest['layers'] ?? null : null;

        self::assertIsArray(
            $layers,
            "Manifest must declare 'layers'.",
        );

        return $layers;
    }

    private static function loader(): ManifestLoader
    {
        return new ManifestLoader(new ManifestSchema(), new ManifestExpander());
    }

    /**
     * Returns the manifest a project gets with the layer selected, as the engine resolves and expands it.
     */
    private static function manifest(string $layer): ProviderManifest
    {
        return self::loader()->manifestFromPath(self::PACKAGE, self::root(), [$layer]);
    }

    private static function root(): string
    {
        return dirname(__DIR__);
    }

    /**
     * Returns the destination of every file under the copied directories of `layers/inertia`.
     *
     * @return list<string>
     */
    private static function sharedFiles(): array
    {
        $prefix = self::root() . '/' . self::SHARED;
        $destinations = [];

        foreach (['public', 'resources', 'src'] as $directory) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($prefix . $directory, RecursiveDirectoryIterator::SKIP_DOTS),
            );

            foreach ($files as $file) {
                if ($file instanceof SplFileInfo) {
                    $destinations[] = str_replace('\\', '/', substr($file->getPathname(), strlen($prefix)));
                }
            }
        }

        return $destinations;
    }
}
