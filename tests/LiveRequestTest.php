<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\widgets\LiveRequest;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use yii2\framework\starter\frontend\tests\Provider\LiveRequestProvider;
use yii2\framework\starter\frontend\tests\support\{LiveRequestController, WebTestCase};

/**
 * Functional tests for {@see LiveRequest} rendered by the actions of a controller, with the time measured from
 * `REQUEST_TIME_FLOAT` or without it.
 *
 * {@see LiveRequestProvider} for test case data providers.
 */
final class LiveRequestTest extends WebTestCase
{
    #[DataProviderExternal(LiveRequestProvider::class, 'actions')]
    public function testControllerActionShowsItsRouteActionAndElapsedTime(
        string $route,
        string $action,
        string $elapsed,
    ): void {
        $response = $this->request(
            'GET',
            "/{$route}",
        );

        self::assertSame(
            200,
            $response->statusCode,
            "Status code must be '200'.",
        );
        self::assertIsString(
            $response->content,
            'Body must be rendered.',
        );
        self::assertStringContainsString(
            "<div><dt>Route</dt><dd><code>{$route}</code></dd></div>\n"
            . "<div><dt>Action</dt><dd><code>{$action}</code></dd></div>\n",
            $response->content,
            'Route and action label must be shown.',
        );
        self::assertMatchesRegularExpression(
            "/<div><dt>Rendered in<\/dt><dd>{$elapsed}<\/dd><\/div>/",
            $response->content,
            'Elapsed time placeholder must be filled.',
        );
    }

    protected static function config(): array
    {
        $config = parent::config();

        $config['controllerMap'] = ['live-request' => LiveRequestController::class];

        return $config;
    }
}
