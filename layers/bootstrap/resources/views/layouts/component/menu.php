<?php

declare(strict_types=1);

use app\helpers\Params;
use app\usecases\shared\view\Navigation;
use yii\helpers\Html;
use yii2\extensions\bootstrap6\enum\Breakpoint;
use yii2\extensions\bootstrap6\Nav;
use yii2\extensions\bootstrap6\NavBar;

/**
 * @var yii\web\View $this view component instance.
 */
$user = Yii::$app->user;
$routes = Navigation::accountRoutes();

// an identity needs no name: `IdentityInterface` declares only the ID and the session key.
$username = $user->identity?->username ?? '';

// the section links point to the home page anchors; `active` is pinned to `false` because the fragment is not part of
// the route, so only a real page is marked current.
$items = [
    [
        'label' => 'What changed',
        'url' => ['/site/home', '#' => 'changes'],
        'active' => false,
    ],
    [
        'label' => 'Try it',
        'url' => ['/site/home', '#' => 'endpoint'],
        'active' => false,
    ],
    [
        'label' => 'Start',
        'url' => ['/site/home', '#' => 'start'],
        'active' => false,
    ],
];

// the entries and their access rules come from the base application, which leaves out an account entry no extension
// declares; the sign-up and sign-in entries are drawn as buttons beside the navigation.
$buttons = [];

foreach (Navigation::items($user) as $item) {
    $class = match ($item['route']) {
        $routes->signup => 'btn-outline site-signup',
        $routes->login => 'site-login',
        default => null,
    };

    if ($class === null) {
        $items[] = ['label' => $item['label'], 'url' => [$item['route']]];
    } else {
        $buttons[] = Html::a(Html::encode($item['label']), [$item['route']], ['class' => $class]);
    }
}

$moon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
    . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
    . '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
$sun = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
    . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
    . '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2'
    . 'M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
$menu = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
    . 'stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M4 7h16M4 12h16M4 17h16"/></svg>';
?>
<header class="site-header">
    <?php NavBar::begin(
        [
            'brandLabel' => $this->render('../_logo', ['height' => 30])
                . Html::tag('span', Html::encode(Params::string('app.brand'))),
            'brandOptions' => [
                'aria-label' => Params::string('app.homeLabel'),
                'class' => 'site-brand',
            ],
            'brandUrl' => Yii::$app->homeUrl,
            'drawerOptions' => [
                'title' => 'Menu',
                'options' => ['class' => 'site-drawer'],
            ],
            'encodeBrandLabel' => false,
            'expand' => Breakpoint::LG,
            'innerContainerOptions' => ['class' => 'container-fluid yb-wrap site-navbar-inner'],
            'options' => [
                'aria-label' => 'Main navigation',
                'class' => 'site-navbar',
                'id' => 'site-navbar',
            ],
            'screenReaderToggleText' => 'Open menu',
            'togglerContent' => $menu,
            'togglerOptions' => ['class' => 'site-toggler'],
        ],
    ) ?>
    <?= Nav::widget(
        [
            'items' => $items,
            'options' => ['class' => 'navbar-nav site-nav'],
        ],
    ) ?>
    <div class="site-actions">
        <button type="button" class="theme-toggle" data-theme-toggle>
            <span class="theme-toggle-to-dark"><?= $moon ?><span><span class="visually-hidden">Switch to </span>Dark mode</span></span>
            <span class="theme-toggle-to-light"><?= $sun ?><span><span class="visually-hidden">Switch to </span>Light mode</span></span>
        </button>
        <?= implode("\n", $buttons) ?>
        <?php if (Navigation::canLogout($user)): ?>
            <?= Html::beginForm([$routes->logout], 'post', ['class' => 'site-logout']) ?>
            <?= Html::submitButton(
                $username === '' ? 'Logout' : 'Logout (' . Html::encode($username) . ')',
                ['class' => 'site-login'],
            ) ?>
            <?= Html::endForm() ?>
        <?php endif ?>
    </div>
    <?php NavBar::end() ?>
</header>
