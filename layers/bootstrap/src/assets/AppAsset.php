<?php

declare(strict_types=1);

/**
 * @see https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace app\assets;

use yii\web\AssetBundle;
use yii\web\View;
use yii2\extensions\bootstrap6\asset\BootstrapAsset;

/**
 * Registers the application stylesheet, the self-hosted fonts and the color mode script on top of the Bootstrap 6
 * stylesheet.
 *
 * The bundle loads no jQuery. Widgets that need the Bootstrap 6 JavaScript module register it themselves, and pages that
 * need the jQuery client scripts, such as the ones with forms, receive them from `yiisoft/yii2-jquery`.
 */
final class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/site.css',
    ];
    public $depends = [
        BootstrapAsset::class,
        FontAsset::class,
    ];
    public $js = [
        'js/color-mode.js',
    ];
    public $jsOptions = [
        'position' => View::POS_HEAD,
    ];
}
