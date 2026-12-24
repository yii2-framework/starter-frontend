<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use yii2\framework\starter\frontend\tests\support\InertiaPagesTestCase;

/**
 * Data provider for {@see InertiaPagesTestCase} test cases.
 *
 * Provides the pages of the view contract of the starter, with the page component of the client each one renders.
 */
final class InertiaPagesProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function guestPages(): array
    {
        return [
            'site/about' => ['/site/about', 'Site/About'],
            'site/contact' => ['/site/contact', 'Site/Contact'],
            'site/home' => ['/', 'Site/Index'],
        ];
    }
}
