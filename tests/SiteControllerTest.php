<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests;

use app\controllers\SiteController;
use yii2\framework\starter\frontend\tests\support\WebTestCase;

/**
 * Functional tests for the pages of {@see SiteController} and the error page rendered for unknown routes.
 */
final class SiteControllerTest extends WebTestCase
{
    public function testAboutPageShowsTheApplicationDescription(): void
    {
        $response = $this->request(
            'GET',
            '/site/about',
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
            '<title>About | My Company</title>',
            $response->content,
            'Title must end with the brand.',
        );
        self::assertStringContainsString(
            '<p class="page-lead">My Company application, built on Yii 22.0 and Bootstrap 6.</p>',
            $response->content,
            'The description parameter must be shown.',
        );
    }

    public function testContactPageRendersTheFieldsOfTheBaseForm(): void
    {
        $response = $this->request(
            'GET',
            '/site/contact',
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
            '<form id="contact-form"',
            $response->content,
            'Contact form must render.',
        );

        foreach (['name', 'email', 'phone', 'subject', 'body'] as $field) {
            self::assertStringContainsString(
                "name=\"ContactForm[{$field}]\"",
                $response->content,
                "Field '{$field}' must render.",
            );
        }
    }

    public function testHomePageRendersWithoutJquery(): void
    {
        $response = $this->request(
            'GET',
            '/',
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
            '<title>Yii 22.0 · The Yii you know. | My Company</title>',
            $response->content,
            'Title must end with the brand.',
        );
        self::assertStringContainsString(
            '<h1 id="pitch">',
            $response->content,
            'Hero heading must render.',
        );
        self::assertStringContainsString(
            'href="/site/home#changes">What changed</a>',
            $response->content,
            'The home sections must be linked.',
        );
        self::assertStringContainsString(
            '<code>/quote</code>',
            $response->content,
            'Endpoint console must render.',
        );
        self::assertDoesNotMatchRegularExpression(
            '/<script[^>]+jquery/i',
            $response->content,
            'No jQuery script must be registered.',
        );
    }

    public function testUnknownRouteRendersNotFoundPage(): void
    {
        $response = $this->request(
            'GET',
            '/no/such/route',
        );

        self::assertSame(
            404,
            $response->statusCode,
            "Status code must be '404'.",
        );
        self::assertIsString(
            $response->content,
            'Error page must be rendered.',
        );
        self::assertStringContainsString(
            '<p class="message-code">404</p>',
            $response->content,
            'Error view must render.',
        );
        self::assertStringContainsString(
            'Page not found.',
            $response->content,
            'Message must be shown.',
        );
    }
}
