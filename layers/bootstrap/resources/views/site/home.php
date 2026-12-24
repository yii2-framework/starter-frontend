<?php

declare(strict_types=1);

use app\assets\HomeAsset;
use app\usecases\QuoteAction;
use app\helpers\Params;
use app\widgets\CodeExcerpt;
use app\widgets\LiveRequest;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @var yii\web\View $this view component instance.
 */
$this->title = 'Yii 22.0 · The Yii you know.';
$this->params['fullWidth'] = true;
$this->params['meta_description'] = 'Try a typed Yii 22.0 action, read the PHP that handles it, and see what changed.';
HomeAsset::register($this);

$guide = static fn(string $path): string => Params::url('links.docs', $path);
$upgrade = Params::url('links.upgrade');
$changelog = Params::url('links.changelog');
$quoteUrl = static fn(int|string $quantity): string => Url::to(['/quote', 'quantity' => $quantity]);
$localOrigin = 'http://' . Params::string('server.host') . ':' . Params::int('server.port');
$discoverySetting = "/^\\s*'actionNamespace' => /";
?>
<div class="quote-home" id="top">
    <section class="hero" aria-labelledby="pitch">
        <div class="wrap hero-grid">
            <div class="hero-copy">
                <p class="release">Yii 22.0</p>
                <h1 id="pitch">The Yii you know. <span>Modern underneath.</span></h1>
                <p class="lead">Keep your controllers, models, and views. With <code>actionNamespace</code>, Yii discovers
                    <code>/quote</code> from the class that defines its input type and allowed HTTP methods.</p>
                <div class="actions">
                    <a class="primary" href="#endpoint">Try this endpoint</a>
                    <a class="text-link" href="#changes">What changed in 22.0</a>
                </div>
            </div>
            <figure class="source" aria-labelledby="codefile">
                <figcaption id="codefile">
                    <span class="file-path"><span class="php-glyph" aria-hidden="true">&lt;?&gt;</span>QuoteAction.php</span>
                    <span class="code-language">PHP</span>
                </figcaption>
                <pre class="code-window" tabindex="0" aria-label="Complete QuoteAction run method"><code><?= CodeExcerpt::widget([
                    'method' => [QuoteAction::class, 'run'],
                    'lineNumbers' => true,
                ]) ?></code></pre>
                <div class="source-foot">
                    <span>QuoteAction::run()</span>
                    <a href="#quote-file">Read the full class <span aria-hidden="true">↓</span></a>
                </div>
            </figure>
        </div>
    </section>

    <section class="endpoint-band" id="endpoint" aria-labelledby="demo-title">
        <div class="wrap endpoint-grid">
            <div class="endpoint-intro">
                <h2 id="demo-title">One route, one class.</h2>
                <p>Send <code>7</code> to get a quote in cents. Send <code>0</code> to reach the action’s range check.
                    Send <code>abc</code> and Yii rejects the input before the method runs.</p>
                <?= Html::a('Standalone actions guide', $guide('guide/structure-standalone-actions/'), ['class' => 'text-link']) ?>
            </div>
            <div class="runner" id="console" data-quote-console>
                <div class="runner-head">
                    <h3><span class="verb">GET</span><code>/quote</code></h3>
                    <?= Html::a('Open JSON response ↗', $quoteUrl(7)) ?>
                </div>
                <?= Html::beginForm(['/quote'], 'get', ['data-quote-form' => true, 'aria-label' => 'Request a quote']) ?>
                    <label for="quantity">Quantity</label>
                    <div class="form-row">
                        <input id="quantity" name="quantity" type="text" value="7" autocomplete="off" spellcheck="false">
                        <button type="submit" class="send">Send request</button>
                    </div>
                <?= Html::endForm() ?>
                <div class="examples">
                    <?= Html::a('Try invalid input', $quoteUrl('abc'), ['data-quote-invalid' => true]) ?>
                    <button type="button" data-quote-options="<?= Html::encode($quoteUrl(7)) ?>" hidden>Try OPTIONS</button>
                    <a href="#quote-file">Read <code>behaviors()</code> and <code>VerbFilter</code></a>
                </div>
                <div class="quote-response" data-quote-output hidden>
                    <div class="response-head"><span data-quote-caption></span><strong data-quote-status></strong></div>
                    <code data-quote-line></code>
                    <pre><code data-quote-body></code></pre>
                </div>
                <span class="visually-hidden" role="status" data-quote-announcement></span>
            </div>
        </div>
        <div class="wrap">
            <details class="full-source" id="source">
                <summary>Read the full QuoteAction class</summary>
                <p>Yii discovers this action in the configured namespace. Its <code>VerbFilter</code> accepts
                    <code>GET</code> and <code>HEAD</code>. Authentication identifies the caller, authorization
                    checks permissions, and CSRF protection guards against forged browser requests.</p>
                <figure class="source">
                    <figcaption id="full-filename"><span class="file-path">src/usecases/QuoteAction.php</span></figcaption>
                    <pre class="code-window" id="quote-file" tabindex="0" aria-labelledby="full-filename"><code><?= CodeExcerpt::widget([
                        'file' => '@app/src/usecases/QuoteAction.php',
                        'from' => '/^<\?php/',
                        'lineNumbers' => true,
                    ]) ?></code></pre>
                </figure>
                <figure class="source">
                    <figcaption id="config-file"><span class="file-path">config/web.php</span></figcaption>
                    <pre class="code-window" tabindex="0" aria-labelledby="config-file"><code><?= CodeExcerpt::widget([
                        'file' => '@app/config/web.php',
                        'from' => $discoverySetting,
                        'to' => $discoverySetting,
                    ]) ?></code></pre>
                </figure>
            </details>
        </div>
    </section>

    <section class="workflow" id="workflow" aria-labelledby="workflow-title">
        <div class="wrap">
            <h2 id="workflow-title">Two ways to make a change. <span>One way to check it.</span></h2>
            <p class="workflow-intro">Give <code>/quote</code> a 100-unit limit in your local checkout.
                The live demo above still accepts 101.</p>
            <div class="workflow-paths">
                <div>
                    <h3>By hand</h3>
                    <p>Open <code>src/usecases/QuoteAction.php</code>. In <code>run()</code>, add an upper bound
                        beside the existing minimum. Throw <code>BadRequestHttpException</code> when the quantity exceeds 100.</p>
                    <p>Keep <code>behaviors()</code> and the JSON response fields as they are.</p>
                </div>
                <div>
                    <h3>With a coding agent</h3>
                    <p class="agent-tools">Paste this example into your coding agent. <a href="#yii-skills">Explore Yii skills.</a></p>
                    <div class="prompt-box">
                        <h4 class="prompt-heading">100 passes. <span>101 doesn’t.</span></h4>
                        <p id="quote-prompt" tabindex="0">Use the <code>yii2-web-routing-actions</code> skill. In <code>src/usecases/QuoteAction.php</code>, cap quotes at 100 units. Keep <code>behaviors()</code> and the JSON response shape unchanged. Verify <code>quantity=100</code> returns HTTP 200 and <code>125000</code> cents, and <code>quantity=101</code> returns HTTP 400.</p>
                        <div class="copy-tools" hidden>
                            <button type="button" class="copy-prompt" aria-controls="quote-prompt">Copy prompt</button>
                            <span class="copy-status" role="status"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="workflow-checks">
                <h3>Check your change</h3>
                <p>Run both requests against your local server; restart a worker runtime first so it loads the edited action. Either approach should give these results.</p>
                <dl>
                    <div>
                        <dt><code>curl -i '<?= Html::encode($localOrigin . $quoteUrl(100)) ?>'</code></dt>
                        <dd><strong>HTTP 200</strong><span>Total of 125,000 cents</span></dd>
                    </div>
                    <div>
                        <dt><code>curl -i '<?= Html::encode($localOrigin . $quoteUrl(101)) ?>'</code></dt>
                        <dd><strong>HTTP 400</strong><span>Quantity exceeds the limit</span></dd>
                    </div>
                </dl>
            </div>

            <aside class="context-skills" id="yii-skills" aria-labelledby="skills-title">
                <div class="skills-heading">
                    <h3 id="skills-title">Yii skills</h3>
                    <?= Html::a('Browse and set up skills ↗', $guide('project/ai-agents/'), ['class' => 'text-link']) ?>
                </div>
                <p>The prompt describes this change. Skills give your agent Yii conventions it can reuse across tasks in your checkout.</p>
                <ul>
                    <li>
                        <?= Html::a('<code>yii2-framework</code>', $guide('guide/skills/yii2-framework/')) ?>
                        <span>Place a controller and its views in the app’s existing directories.</span>
                    </li>
                    <li>
                        <?= Html::a('<code>yii2-web-routing-actions</code>', $guide('guide/skills/yii2-web-routing-actions/')) ?>
                        <span>Trace <code>/quote</code> to its action and check which HTTP methods it accepts.</span>
                    </li>
                    <li>
                        <?= Html::a('<code>yii2-testing-fixtures</code>', $guide('guide/skills/yii2-testing-fixtures/')) ?>
                        <span>Write a boundary test with the app’s existing runner, or isolate fixture data between runs.</span>
                    </li>
                </ul>
            </aside>
        </div>
    </section>

    <section class="change-section" id="changes" aria-labelledby="changes-title">
        <div class="wrap">
            <div class="section-cap">
                <h2 id="changes-title">Also in Yii 22.0</h2>
                <?= Html::a('Full changelog ↗', $changelog, ['class' => 'text-link']) ?>
            </div>
            <dl class="notes">
                <div>
                    <dt>Keep jQuery behavior in existing widgets</dt>
                    <dd><code>ActiveForm</code> and <code>GridView</code> still render HTML. To keep their Yii 2.0
                        client-side behavior, install and bootstrap <code>yiisoft/yii2-jquery</code>.
                        <?= Html::a('Widget migration guide', $upgrade . '#jquery-integration-moved-to-yiisoftyii2-jquery') ?></dd>
                </div>
                <div>
                    <dt>Redact sensitive arguments in stack traces</dt>
                    <dd>PHP now hides the password argument in <code>Security::validatePassword()</code> and the
                        token argument in <code>User::loginByAccessToken()</code> when it displays those stack frames.
                        <?= Html::a('See the annotated parameters', 'https://github.com/yiisoft/yii2/pull/20845') ?></dd>
                </div>
                <div>
                    <dt>Use your existing PSR-3 logger</dt>
                    <dd>Forward Yii messages to a PSR-3 logger, or send PSR-3 messages into Yii.</dd>
                </div>
                <div>
                    <dt>Page through a whole UNION</dt>
                    <dd>Sort and paginate the combined result with <code>unionOrderBy()</code>, <code>unionLimit()</code>,
                        and <code>unionOffset()</code>.</dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="resources" id="start" aria-label="Run and upgrade">
        <div class="wrap utility-grid">
            <article>
                <h2>Run it locally</h2>
                <p>Use PHP 8.3+ with <code>ext-zlib</code> and Composer. From this demo’s checkout, install the
                    dependencies and start PHP’s built-in web server. To serve the same application
                    from a RoadRunner worker, follow <code>runtimes/roadrunner/README.md</code>.</p>
                <pre class="commands"><code>composer install
./yii serve</code></pre>
                <p class="links">
                    <?= Html::a('RoadRunner guide', $guide('extensions/road-runner/')) ?>
                    <?= Html::a('PSR bridge', $guide('extensions/psr-bridge/')) ?>
                </p>
            </article>
            <article>
                <h2>Coming from Yii 2.0?</h2>
                <p>Controllers, views, and Active Record carry forward. Start with the upgrade notes for the changes
                    that affect an existing application.</p>
                <p class="links">
                    <?= Html::a('Upgrade notes', $upgrade) ?>
                    <?= Html::a('22.0 changelog', $changelog) ?>
                </p>
                <p>In this template, Foxy installs Bootstrap 6 and the other front-end assets through Composer.</p>
                <p class="links" id="assets">
                    <?= Html::a('Front-end packages', $guide('extensions/foxy/getting-started/')) ?>
                    <?= Html::a('Bootstrap 6 migration', $guide('extensions/bootstrap6/migration/')) ?>
                    <?= Html::a('Coding agent skills', $guide('project/ai-agents/')) ?>
                </p>
            </article>
        </div>
    </section>

    <aside class="inspect" aria-labelledby="inspect-title">
        <div class="wrap inspect-grid">
            <div>
                <h2 id="inspect-title">Inspect this homepage request</h2>
                <p>See the route and action that served this page, the time to render the layout, and the PHP process that answered.</p>
            </div>
            <details class="worker-inspect" id="worker">
                <summary class="outline">Request diagnostics</summary>
                <?= LiveRequest::widget() ?>
            </details>
        </div>
    </aside>
</div>
