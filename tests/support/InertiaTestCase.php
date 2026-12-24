<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use RuntimeException;
use yii\helpers\{ArrayHelper, FileHelper};
use yii\web\Application;

use function array_keys;
use function file_put_contents;
use function hash;
use function is_array;
use function is_file;
use function json_decode;
use function sort;
use function unlink;

/**
 * Runs the starter with an Inertia layer applied: the renderer of `layers/inertia`, and the root view and the
 * configuration file of the layer that {@see layer()} names.
 *
 * The web root is a directory under the runtime directory of the suite, so a test can write the files Vite writes
 * there: {@see setUp()} writes a build manifest with {@see ASSET_SCRIPT} and {@see ASSET_STYLESHEET} for the entry
 * point of the layer, and removes `hot`.
 */
abstract class InertiaTestCase extends WebTestCase
{
    /**
     * Script the build manifest of the tests names for the entry point.
     */
    protected const string ASSET_SCRIPT = 'assets/app-test.js';
    /**
     * Stylesheet the build manifest of the tests names for the entry point.
     */
    protected const string ASSET_STYLESHEET = 'assets/app-test.css';

    /**
     * Returns the web root of the application.
     */
    public static function webroot(): string
    {
        return self::runtimePath() . '/webroot';
    }

    /**
     * Returns the value at a dotted path of a decoded page object, for example `props.auth.user`, or `null` when the
     * path does not exist.
     *
     * @param array<array-key, mixed> $page Decoded page object.
     */
    protected static function at(array $page, string $path): mixed
    {
        return ArrayHelper::getValue($page, $path);
    }

    /**
     * Returns the build manifest the tests write for the entry point of the layer.
     */
    protected static function buildManifest(): string
    {
        $entrypoint = static::entrypoint();
        $script = self::ASSET_SCRIPT;
        $stylesheet = self::ASSET_STYLESHEET;

        return <<<JSON
        {
            "{$entrypoint}": {
                "file": "{$script}",
                "name": "app",
                "src": "{$entrypoint}",
                "isEntry": true,
                "css": [
                    "{$stylesheet}"
                ]
            }
        }
        JSON;
    }

    /**
     * Builds the application with the entry script in the web root, which the glue class needs to exist.
     */
    protected static function createApplication(): Application
    {
        $_SERVER['SCRIPT_FILENAME'] = static::scriptFile();
        $_SERVER['SCRIPT_NAME'] = '/index.php';

        return parent::createApplication();
    }

    /**
     * Returns the entry point the layer registers, relative to the project root.
     */
    abstract protected static function entrypoint(): string;

    /**
     * Dispatches an Inertia visit and returns the page object of the response.
     *
     * @param string $method HTTP method, for example `GET`.
     * @param string $uri Request URI with an optional query string.
     * @param array<string, mixed> $post Body parameters.
     *
     * @return array<string, mixed> Decoded page object.
     */
    protected function inertia(string $method, string $uri, array $post = []): array
    {
        $response = $this->request($method, $uri, $post, self::inertiaHeaders());

        $page = json_decode((string) $response->content, true);

        if (!is_array($page)) {
            throw new RuntimeException(
                "The response to '{$method} {$uri}' is not an Inertia page: {$response->statusCode}.",
            );
        }

        /** @var array<string, mixed> $page */
        return $page;
    }

    /**
     * Returns the headers the Inertia client sends with a visit, with the asset version of the build manifest.
     *
     * @return array<string, string>
     */
    protected static function inertiaHeaders(): array
    {
        return [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => hash('xxh128', static::buildManifest()),
            'X-Requested-With' => 'XMLHttpRequest',
        ];
    }

    /**
     * Returns the keys of the array at a dotted path of a decoded page object, in ascending order; an empty list when
     * the value is not an array.
     *
     * @param array<array-key, mixed> $page Decoded page object.
     *
     * @return list<array-key>
     */
    protected static function keysAt(array $page, string $path): array
    {
        $value = self::at($page, $path);
        $keys = is_array($value) ? array_keys($value) : [];

        sort($keys);

        return $keys;
    }

    protected static function scriptFile(): string
    {
        return static::webroot() . '/index.php';
    }

    protected function setUp(): void
    {
        parent::setUp();

        // the suite empties the runtime directory before the first test of a class.
        FileHelper::createDirectory(static::webroot() . '/build/.vite');

        self::writeFile(static::webroot() . '/build/.vite/manifest.json', static::buildManifest());

        if (is_file(static::webroot() . '/hot')) {
            unlink(static::webroot() . '/hot');
        }
    }

    /**
     * Writes a file of the web root.
     */
    protected static function writeFile(string $path, string $content): void
    {
        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException(
                "Unable to write '{$path}'.",
            );
        }
    }
}
