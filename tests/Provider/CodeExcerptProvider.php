<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use ArrayObject;
use yii2\framework\starter\frontend\tests\CodeExcerptTest;

/**
 * Data provider for {@see CodeExcerptTest} test cases.
 *
 * Provides the configurations the widget rejects, with the message of each rejection.
 */
final class CodeExcerptProvider
{
    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidConfigs(): array
    {
        return [
            'end boundary not found' => [
                ['file' => '@yii/BaseYii.php', 'from' => '/^namespace /', 'to' => '/^no such line$/'],
                'The code excerpt boundaries were not found in "@yii/BaseYii.php".',
            ],
            'internal method' => [
                ['method' => [ArrayObject::class, 'count']],
                'The method source is unavailable.',
            ],
            'missing file' => [
                ['file' => '@yii/missing-file.php', 'from' => '/^namespace /'],
                'Unable to read the code excerpt source "@yii/missing-file.php".',
            ],
            'start boundary not found' => [
                ['file' => '@yii/BaseYii.php', 'from' => '/^no such line$/'],
                'The code excerpt boundaries were not found in "@yii/BaseYii.php".',
            ],
        ];
    }
}
