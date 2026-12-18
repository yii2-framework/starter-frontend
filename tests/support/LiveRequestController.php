<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use app\widgets\LiveRequest;
use yii\web\Controller;

/**
 * Renders {@see LiveRequest} in the layout of the layer from an inline action and from a standalone action of a
 * controller, which the routes of the layer, discovered through `actionNamespace`, do not have.
 */
final class LiveRequestController extends Controller
{
    public function actionInline(): string
    {
        return $this->renderContent(LiveRequest::widget());
    }

    public function actions(): array
    {
        return ['standalone' => LiveRequestAction::class];
    }

    /**
     * Renders the widget as under a server that does not set `REQUEST_TIME_FLOAT`.
     */
    public function actionUntimed(): string
    {
        unset($_SERVER['REQUEST_TIME_FLOAT']);

        return $this->renderContent(LiveRequest::widget());
    }
}
