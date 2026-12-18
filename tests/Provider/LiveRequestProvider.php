<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\Provider;

use yii2\framework\starter\frontend\tests\LiveRequestTest;

/**
 * Data provider for {@see LiveRequestTest} test cases.
 *
 * Provides the actions of the test controller with the route, the action label and the elapsed time each one shows.
 */
final class LiveRequestProvider
{
    /**
     * @return array<string, array{string, string, string}>
     */
    public static function actions(): array
    {
        return [
            'inline action' => [
                'live-request/inline',
                'LiveRequestController::actionInline()',
                '\d+\.\d ms',
            ],
            'standalone action' => [
                'live-request/standalone',
                'LiveRequestAction::run()',
                '\d+\.\d ms',
            ],
            'server without a request start time' => [
                'live-request/untimed',
                'LiveRequestController::actionUntimed()',
                'n\/a',
            ],
        ];
    }
}
