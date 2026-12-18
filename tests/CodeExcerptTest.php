<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\widgets\CodeExcerpt;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use yii\base\InvalidConfigException;
use yii2\framework\starter\frontend\tests\Provider\CodeExcerptProvider;

use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

/**
 * Unit tests for {@see CodeExcerpt} rendering JSON data, stripping doc comments and rejecting sources it cannot read.
 *
 * {@see CodeExcerptProvider} for test case data providers.
 */
final class CodeExcerptTest extends TestCase
{
    public function testDataRendersAsHighlightedJson(): void
    {
        self::assertSame(
            '<span class="line">{</span>'
            . '<span class="line indent-1">    <span class="tok-str">&quot;quote&quot;</span>: '
            . '<span class="tok-str">&quot;say \&quot;a&lt;b\&quot;&quot;</span>,</span>'
            . '<span class="line indent-1">    <span class="tok-str">&quot;cents&quot;</span>: 700</span>'
            . '<span class="line">}</span>',
            CodeExcerpt::widget(['data' => ['quote' => 'say "a<b"', 'cents' => 700]]),
            'Strings, escaped quotes included, must be highlighted and encoded, one line per JSON line.',
        );
    }

    public function testStripDocCommentsOmitsTheCommentAndTheWhitespaceAfterIt(): void
    {
        self::assertSame(
            '<span class="line">&lt;?php</span>'
            . '<span class="line"><span class="tok-kw">function</span> f() {}</span>'
            . '<span class="line"><span class="tok-var">$x</span> = <span class="tok-num">1</span>;</span>',
            self::excerpt(
                "<?php\n/** Function. */\nfunction f() {}\n/** Variable. */\$x = 1;\n",
                ['from' => '/^<\?php/', 'stripDocComments' => true],
            ),
            'Only the doc comments and the line break after the first one must be omitted.',
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProviderExternal(CodeExcerptProvider::class, 'invalidConfigs')]
    public function testThrowInvalidConfigExceptionForASourceItCannotRead(array $config, string $message): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage(
            $message,
        );

        CodeExcerpt::widget($config);
    }

    /**
     * Renders an excerpt of the given source, written to a temporary file.
     *
     * @param array<string, mixed> $config Widget configuration besides `file`.
     */
    private static function excerpt(string $source, array $config): string
    {
        $file = tempnam(sys_get_temp_dir(), 'excerpt');

        if ($file === false || file_put_contents($file, $source) === false) {
            throw new RuntimeException(
                'Unable to write the excerpt source.',
            );
        }

        try {
            return CodeExcerpt::widget(['file' => $file, ...$config]);
        } finally {
            unlink($file);
        }
    }
}
