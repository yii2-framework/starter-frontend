<?php

declare(strict_types=1);

namespace app\usecases\shared\view;

use InvalidArgumentException;
use Throwable;
use Yii;
use yii\inertia\{Inertia, Manager};
use yii\web\{HttpException, Response};

use function array_slice;
use function count;
use function filter_var;
use function gmdate;
use function hash;
use function intdiv;
use function is_int;
use function is_string;
use function microtime;
use function min;
use function sprintf;
use function strtoupper;
use function substr;

/**
 * Renders the views of the starter as Inertia pages: each view name maps to a page component of the client under
 * `resources/js/Pages`, and its parameters become serializable props.
 *
 * The `inertia-react` and `inertia-vue` layers bind this class to {@see ViewRendererInterface} in
 * `config/extensions/frontend.php`. A new page needs an entry in {@see COMPONENTS} and a component with that name; a
 * view without an entry throws {@see InvalidArgumentException}.
 *
 * The `site/error` view answers an Inertia visit with the `Site/Error` component and the status of the error, and an
 * `AJAX` request that is not an Inertia visit with the plain-text summary `<name>: <message>`, as the default renderer
 * of the starter does.
 */
final class InertiaViewRenderer implements ViewRendererInterface
{
    /**
     * Page component of each view name the starter renders.
     *
     * @var array<string, string>
     */
    public const array COMPONENTS = [
        'site/about' => 'Site/About',
        'site/contact' => 'Site/Contact',
        'site/error' => 'Site/Error',
        'site/home' => 'Site/Index',
    ];
    /**
     * Entries of the home page demonstration loaded on scroll, a few at a time.
     */
    public const int PROTOCOL_PAGE_SIZE = 3;
    /**
     * Steps of an Inertia visit, shown by the infinite scroll demonstration of the home page.
     *
     * @var list<array{id: int, layer: string, title: string, detail: string, accent: string}>
     */
    public const array PROTOCOL_TRACE = [
        [
            'id' => 1,
            'layer' => 'YII ADAPTER',
            'title' => 'Yii receives the visit.',
            'detail' => 'The adapter translates the incoming request into a framework-neutral context.',
            'accent' => 'blue',
        ],
        [
            'id' => 2,
            'layer' => 'PHP CORE',
            'title' => 'One page contract is shaped.',
            'detail' => 'Component, props, URL, version, and protocol metadata stay together.',
            'accent' => 'green',
        ],
        [
            'id' => 3,
            'layer' => 'SCROLL PROP',
            'title' => 'The next page is declared.',
            'detail' => 'Scroll metadata names the query key and the adjacent page identifiers.',
            'accent' => 'orange',
        ],
        [
            'id' => 4,
            'layer' => 'OBSERVER',
            'title' => 'The boundary enters view.',
            'detail' => 'The client detects the edge of this contained scroll window.',
            'accent' => 'blue',
        ],
        [
            'id' => 5,
            'layer' => 'PARTIAL RELOAD',
            'title' => 'Only one prop travels.',
            'detail' => 'Inertia requests protocolFeed instead of rebuilding the complete page.',
            'accent' => 'green',
        ],
        [
            'id' => 6,
            'layer' => 'MERGE INTENT',
            'title' => 'The next slice is appended.',
            'detail' => 'The protocol marks protocolFeed.data as the merge path.',
            'accent' => 'orange',
        ],
        [
            'id' => 7,
            'layer' => 'INTERFACE',
            'title' => 'Existing entries remain.',
            'detail' => 'The client extends the list without remounting the surrounding evaluation.',
            'accent' => 'blue',
        ],
        [
            'id' => 8,
            'layer' => 'HISTORY',
            'title' => 'The visible page follows.',
            'detail' => 'The query string tracks the page with the largest visible share.',
            'accent' => 'green',
        ],
        [
            'id' => 9,
            'layer' => 'COMPLETE',
            'title' => 'The final cursor resolves.',
            'detail' => 'A null next page stops requests at the last protocol boundary.',
            'accent' => 'orange',
        ],
    ];

    public function render(string $view, array $params = []): Response|string
    {
        $component = self::COMPONENTS[$view] ?? throw new InvalidArgumentException(
            "No Inertia page component is mapped for the '{$view}' view.",
        );

        if ($view === 'site/error') {
            return $this->renderError($component, $params);
        }

        return Inertia::render($component, $this->props($view));
    }

    /**
     * Returns the props of the home page: one slice of the infinite scroll demonstration and the runtime details.
     *
     * @return array<string, mixed>
     */
    private function homeProps(): array
    {
        $pages = intdiv(count(self::PROTOCOL_TRACE) + self::PROTOCOL_PAGE_SIZE - 1, self::PROTOCOL_PAGE_SIZE);
        $requested = filter_var(
            Yii::$app->request->getQueryParam('protocol', 1),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );
        $page = is_int($requested) ? min($requested, $pages) : 1;

        return [
            'protocolFeed' => Inertia::scroll(
                [
                    'data' => array_slice(
                        self::PROTOCOL_TRACE,
                        ($page - 1) * self::PROTOCOL_PAGE_SIZE,
                        self::PROTOCOL_PAGE_SIZE,
                    ),
                    'page' => $page,
                    'pages' => $pages,
                    'total' => count(self::PROTOCOL_TRACE),
                ],
                Inertia::scrollMetadata(
                    pageName: 'protocol',
                    previousPage: $page > 1 ? $page - 1 : null,
                    nextPage: $page < $pages ? $page + 1 : null,
                    currentPage: $page,
                ),
            ),
            'runtime' => [
                'framework' => Yii::getVersion(),
                'php' => PHP_VERSION,
                'requestId' => strtoupper(substr(hash('sha256', sprintf('%.6F', microtime(true))), 0, 8)),
                'servedAt' => gmdate('H:i:s') . ' UTC',
            ],
        ];
    }

    /**
     * Returns whether the current request is an Inertia visit.
     */
    private function isInertiaVisit(): bool
    {
        $inertia = Yii::$app->get('inertia', false);

        return $inertia instanceof Manager && $inertia->isInertiaRequest();
    }

    /**
     * Returns the props of a view.
     *
     * @return array<string, mixed>
     */
    private function props(string $view): array
    {
        return match ($view) {
            'site/contact' => ['supportEmail' => Yii::$app->params['supportEmail'] ?? ''],
            'site/home' => $this->homeProps(),
            default => [],
        };
    }

    /**
     * Renders the `site/error` view with the status of the error, which the Inertia page response would otherwise
     * replace with `200`.
     *
     * @param string $component Page component of the error view.
     * @param array<string, mixed> $params Parameters of the error view: `exception`, `message` and `name`.
     */
    private function renderError(string $component, array $params): Response|string
    {
        $exception = $params['exception'] ?? null;

        if (!$exception instanceof Throwable) {
            throw new InvalidArgumentException(
                "The 'site/error' view requires a Throwable 'exception' parameter.",
            );
        }

        $message = $this->stringParam($params, 'message');
        $name = $this->stringParam($params, 'name');

        // an `AJAX` request that is not an Inertia visit cannot render a page component.
        if (Yii::$app->request->getIsAjax() && !$this->isInertiaVisit()) {
            return "{$name}: {$message}";
        }

        $status = $exception instanceof HttpException ? $exception->statusCode : 500;

        $response = Inertia::render(
            $component,
            [
                'message' => $message,
                'name' => $name,
                'status' => $status,
            ],
        );

        $response->setStatusCode($status);

        return $response;
    }

    /**
     * Returns a `string` parameter of a view.
     *
     * @param array<string, mixed> $params Parameters of the view.
     *
     * @throws InvalidArgumentException if the parameter is missing or not a `string`.
     */
    private function stringParam(array $params, string $name): string
    {
        $value = $params[$name] ?? null;

        if (!is_string($value)) {
            throw new InvalidArgumentException(
                "The view requires a string '{$name}' parameter.",
            );
        }

        return $value;
    }
}
