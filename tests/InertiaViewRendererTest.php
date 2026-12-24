<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\usecases\shared\view\InertiaViewRenderer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use yii2\framework\starter\frontend\tests\Provider\{InertiaLayerProvider, InertiaViewRendererProvider};

use function array_keys;
use function basename;
use function dirname;
use function file_get_contents;
use function glob;
use function preg_match_all;
use function sort;

/**
 * Unit tests for {@see InertiaViewRenderer} mapping the view contract of `yii2-framework/starter` to the page
 * components of both clients and rejecting views and parameters it cannot render.
 *
 * {@see InertiaLayerProvider} and {@see InertiaViewRendererProvider} for test case data providers.
 */
final class InertiaViewRendererTest extends TestCase
{
    #[DataProviderExternal(InertiaLayerProvider::class, 'names')]
    public function testClientHasThePageOfEveryComponentAndNoOther(string $layer): void
    {
        // the extension each client resolves its pages with.
        $extension = $layer === 'inertia-react' ? 'jsx' : 'vue';
        $expected = [];
        $pages = [];

        foreach (InertiaViewRenderer::COMPONENTS as $component) {
            $expected[] = "{$component}.{$extension}";
        }

        foreach (self::files(dirname(__DIR__) . "/layers/{$layer}/resources/js/Pages/*/*.*") as $file) {
            $pages[] = basename(dirname($file)) . '/' . basename($file);
        }

        self::assertSame(
            self::sorted($expected),
            self::sorted($pages),
            'The pages of the client must be the mapped components, in the file type the client resolves.',
        );
    }

    public function testEveryViewTheStarterRendersIsProvidedByEveryLayer(): void
    {
        $root = dirname(__DIR__);
        $contract = [];
        $templates = [];

        foreach (self::files("{$root}/vendor/yii2-framework/starter/src/usecases/*/*Action.php") as $file) {
            preg_match_all("~->render\\(\\s*'([^']+)'~", (string) file_get_contents($file), $matches);

            $contract = [...$contract, ...$matches[1]];
        }

        foreach (self::files("{$root}/layers/bootstrap/resources/views/site/*.php") as $file) {
            $templates[] = 'site/' . basename($file, '.php');
        }

        self::assertSame(
            ['site/about', 'site/contact', 'site/error', 'site/home'],
            self::sorted($contract),
            'The contract of the starter must be the one the layers were written for.',
        );
        self::assertSame(
            [self::sorted($contract), self::sorted($contract)],
            [self::sorted($templates), self::sorted(array_keys(InertiaViewRenderer::COMPONENTS))],
            'The templates and the map must name exactly the views of the starter.',
        );
    }

    /**
     * @param array<string, mixed> $params
     */
    #[DataProviderExternal(InertiaViewRendererProvider::class, 'invalidViews')]
    public function testThrowInvalidArgumentExceptionForAViewItCannotRender(
        string $view,
        array $params,
        string $message,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        (new InertiaViewRenderer())->render($view, $params);
    }

    /**
     * @return list<string>
     */
    private static function files(string $pattern): array
    {
        $files = glob($pattern);

        return $files === false ? [] : $files;
    }

    /**
     * @param array<array-key, string> $values
     *
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        sort($values);

        return $values;
    }
}
