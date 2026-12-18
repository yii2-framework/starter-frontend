<?php

declare(strict_types=1);

namespace yii2\framework\starter\frontend\tests\support;

use app\widgets\LiveRequest;
use RuntimeException;
use yii\base\Action;

/**
 * Standalone action of {@see LiveRequestController} that renders {@see LiveRequest} in the layout of the layer.
 *
 * @extends Action<LiveRequestController>
 */
final class LiveRequestAction extends Action
{
    public function run(): string
    {
        if ($this->controller === null) {
            throw new RuntimeException(
                'The action must run in its controller.',
            );
        }

        return $this->controller->renderContent(LiveRequest::widget());
    }
}
